<?php

/**
 * Copyright © 2026 Blue Fairy Development. All rights reserved.
 */

declare(strict_types=1);

namespace BlueFairy\MegaMenuHyva\Test\Integration\Controller;

use BlueFairy\MegaMenu\Model\CacheTag;
use BlueFairy\MegaMenu\Model\Config;
use BlueFairy\MegaMenu\Test\Integration\Helper\CategoryPermissions;
use BlueFairy\MegaMenu\Test\Integration\Helper\RestrictedMenu;
use BlueFairy\MegaMenu\Test\Integration\Helper\Shoppers;
use BlueFairy\MegaMenu\Test\Integration\Helper\VarnishPurges;
use Magento\Customer\Model\Context as CustomerContext;
use Magento\Framework\App\Cache\TypeListInterface;
use Magento\Framework\App\CacheInterface;
use Magento\Framework\App\Config\MutableScopeConfigInterface;
use Magento\Framework\App\Http\Context as HttpContext;
use Magento\Framework\Indexer\IndexerRegistry;
use Magento\Framework\Serialize\Serializer\Base64Json;
use Magento\Framework\View\DesignInterface;
use Magento\Store\Model\ScopeInterface;
use Magento\TestFramework\TestCase\AbstractController;
use Magento\Theme\Model\ResourceModel\Theme\CollectionFactory as ThemeCollectionFactory;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * M2MAP-1246: on a Hyvä page a category that Adobe Commerce shows to one customer group only is in the desktop
 * and the phone menu for that group and for nobody else; and a changed permission drops the kept page.
 *
 * No DB isolation: a permission works once it is committed. tearDown() deletes what was committed.
 *
 * @magentoAppArea frontend
 * @magentoDbIsolation disabled
 * @magentoAppIsolation enabled
 * @magentoCache full_page enabled
 */
#[CoversNothing]
class ThePageShowsACategoryToItsGroupOnlyTest extends AbstractController
{
    private const HYVA_THEME = 'frontend/Hyva/default-csp';

    private RestrictedMenu $menu;

    private Shoppers $shoppers;

    protected function setUp(): void
    {
        parent::setUp();
        $this->menu = new RestrictedMenu();
        $this->shoppers = new Shoppers();
        if (!CategoryPermissions::exist()) {
            self::markTestSkipped(CategoryPermissions::NOT_HERE);
        }
        $config = $this->_objectManager->get(MutableScopeConfigInterface::class);
        $config->setValue(Config::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, 'default');
        $this->_objectManager->removeSharedInstance(Config::class);
        $this->_objectManager->get(CacheInterface::class)->clean([CacheTag::SENTINEL]);
        $types = $this->_objectManager->get(TypeListInterface::class);
        foreach (['block_html', 'full_page', 'layout'] as $type) {
            $types->cleanType($type);
        }
        $theme = $this->_objectManager->get(ThemeCollectionFactory::class)->create()
            ->getThemeByFullPath(self::HYVA_THEME);
        $config->setValue('design/theme/theme_id', (string) $theme->getId(), ScopeInterface::SCOPE_STORE, 'default');
        $this->_objectManager->get(DesignInterface::class)->setDesignTheme($theme, 'frontend');
    }

    protected function tearDown(): void
    {
        $this->menu->delete();
        RestrictedMenu::asAdmin(fn () => $this->shoppers->delete());
        parent::tearDown();
    }

    /**
     * @return array<string, array{int, bool, bool}>
     */
    public static function shoppers(): array
    {
        return [
            'guest' => [Shoppers::GUEST, true, false],
            'retail customer' => [Shoppers::RETAIL, true, false],
            'trade customer' => [Shoppers::TRADE, true, false],
            'guest, hidden by default' => [Shoppers::GUEST, false, false],
            'retail customer, hidden by default' => [Shoppers::RETAIL, false, false],
            'trade customer, hidden by default' => [Shoppers::TRADE, false, false],
            'guest, flat categories' => [Shoppers::GUEST, true, true],
            'trade customer, flat categories' => [Shoppers::TRADE, true, true],
        ];
    }

    #[DataProvider('shoppers')]
    public function testTheMenuOfAShopper(int $group, bool $allowedByDefault, bool $flat): void
    {
        $this->menu->create($allowedByDefault);
        if ($flat) {
            $this->_objectManager->get(MutableScopeConfigInterface::class)
                ->setValue('catalog/frontend/flat_catalog_category', '1', ScopeInterface::SCOPE_STORE, 'default');
            $this->_objectManager->get(IndexerRegistry::class)->get('catalog_category_flat')->reindexAll();
        }
        $this->shoppers->signIn($group);
        // Signing in put the group here too; on a real page Magento does, from the session.
        $this->_objectManager->get(HttpContext::class)->_resetState();
        $this->dispatch('/');

        $body = (string) $this->getResponse()->getBody();
        $names = $group === Shoppers::TRADE ? RestrictedMenu::FOR_TRADE : RestrictedMenu::FOR_ALL;
        foreach (['megaMenuDesktop' => 'desktop', 'megaMenuMobile' => 'phone'] as $component => $where) {
            $start = strpos($body, 'x-data="' . $component . '"');
            self::assertNotFalse($start, 'no Hyvä ' . $where . ' menu');
            $menu = substr($body, $start, (int) strpos($body, '</nav>', $start) - $start);
            // Of the desktop menu too: the plain links for a panel that cannot load name the subcategories.
            self::assertSame($names, RestrictedMenu::namesIn($menu), $where);
        }
        foreach (array_diff(RestrictedMenu::FOR_TRADE, $names) as $hidden) {
            self::assertStringNotContainsString(RestrictedMenu::urlKey($hidden) . '-', $body, 'its link is on the page');
        }
        // The page cache, Magento's own or Varnish, keeps a page for each customer group in this context.
        self::assertSame(
            (string) $group,
            (string) $this->_objectManager->get(HttpContext::class)->getValue(CustomerContext::CONTEXT_GROUP),
            'the page would be kept for another group'
        );
    }

    /**
     * @return array<string, array{int, string[], string}> what the shopper sees at first, and what is allowed later
     */
    public static function keptMenus(): array
    {
        return [
            'of a guest' => [Shoppers::GUEST, RestrictedMenu::FOR_ALL, RestrictedMenu::TRADE],
            'of a trade customer' => [Shoppers::TRADE, RestrictedMenu::FOR_TRADE, RestrictedMenu::OPEN_CHILD],
        ];
    }

    /**
     * Hyvä's header is never block-cached: the page, or with Varnish the menu's fragment, is what is kept.
     *
     * The save of a category purges its own tag as well, which a menu that shows the category has. So only the purges by
     * a tag of the mega menu count here: they alone reach a menu that did not show it.
     *
     * @param string[] $names
     * @magentoCache block_html enabled
     * @magentoCache full_page enabled
     */
    #[DataProvider('keptMenus')]
    public function testAChangedPermissionDropsTheKeptMenu(int $group, array $names, string $allowedLater): void
    {
        $this->menu->create();
        VarnishPurges::useVarnish();
        $this->shoppers->signIn($group);
        $this->getRequest()->setParams([
            'blocks' => '["topmenu_generic"]',
            'handles' => $this->_objectManager->get(Base64Json::class)->serialize(['default', 'hyva_default']),
        ]);
        $this->dispatch('/page_cache/block/esi');
        self::assertSame($names, RestrictedMenu::namesIn((string) $this->getResponse()->getBody()));
        $header = $this->getResponse()->getHeader('X-Magento-Tags');
        $tags = $header ? (string) $header->getFieldValue() : '';

        $hidden = VarnishPurges::during(fn () => CategoryPermissions::set(
            $this->menu->id(RestrictedMenu::OPEN_CHILD),
            [CategoryPermissions::EVERY_GROUP => CategoryPermissions::DENY]
        ));
        self::assertTrue(VarnishPurges::drop(self::ofTheMegaMenu($hidden), $tags), 'hidden later: stays in Varnish');

        $allowed = VarnishPurges::during(fn () => CategoryPermissions::set(
            $this->menu->id($allowedLater),
            [CategoryPermissions::EVERY_GROUP => CategoryPermissions::ALLOW]
        ));
        self::assertTrue(VarnishPurges::drop(self::ofTheMegaMenu($allowed), $tags), 'allowed later: stays in Varnish');
    }

    /**
     * @param string[] $patterns
     * @return string[] those that name a tag of the mega menu
     */
    private static function ofTheMegaMenu(array $patterns): array
    {
        return array_values(array_filter(
            $patterns,
            static fn (string $pattern): bool => str_contains($pattern, CacheTag::SENTINEL)
        ));
    }
}
