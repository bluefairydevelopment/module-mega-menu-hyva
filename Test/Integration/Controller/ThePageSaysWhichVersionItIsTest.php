<?php

/**
 * Copyright © 2026 Blue Fairy Development. All rights reserved.
 */

declare(strict_types=1);

namespace BlueFairy\MegaMenuHyva\Test\Integration\Controller;

use BlueFairy\MegaMenu\Model\CacheTag;
use BlueFairy\MegaMenu\Model\CatalogPermissions\Availability;
use BlueFairy\MegaMenu\Model\CatalogPermissions\CustomerGroupHash;
use BlueFairy\MegaMenu\Model\Config;
use BlueFairy\MegaMenu\Test\Integration\Helper\CategoryPermissions;
use BlueFairy\MegaMenu\Test\Integration\Helper\NextRequest;
use BlueFairy\MegaMenu\Test\Integration\Helper\RestrictedMenu;
use BlueFairy\MegaMenu\Test\Integration\Helper\Shoppers;
use BlueFairy\MegaMenu\Test\Integration\Helper\VarnishPurges;
use BlueFairy\MegaMenuHyva\ViewModel\MenuSettings;
use Magento\Framework\App\Cache\TypeListInterface;
use Magento\Framework\App\CacheInterface;
use Magento\Framework\App\Config\MutableScopeConfigInterface;
use Magento\Framework\App\Http\Context as HttpContext;
use Magento\Framework\Module\Manager;
use Magento\Framework\Serialize\Serializer\Base64Json;
use Magento\Framework\View\DesignInterface;
use Magento\Framework\View\Result\PageFactory;
use Magento\Store\Model\ScopeInterface;
use Magento\TestFramework\TestCase\AbstractController;
use Magento\Theme\Model\ResourceModel\Theme\CollectionFactory as ThemeCollectionFactory;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * M2MAP-1254: while Category Permissions are on, the desktop menu carries a marker of the page's version and a hash of
 * the customer group the page was made for, and nothing of it anywhere else.
 *
 * No DB isolation: a permission works once it is committed. tearDown() deletes what was committed.
 *
 * @magentoAppArea frontend
 * @magentoDbIsolation disabled
 * @magentoAppIsolation enabled
 * @magentoCache full_page enabled
 */
#[CoversNothing]
class ThePageSaysWhichVersionItIsTest extends AbstractController
{
    private const VERSION = 'data-page-version';

    private const GROUP = 'data-customer-group';

    private RestrictedMenu $menu;

    /** @var Shoppers[] */
    private array $shoppers;

    protected function setUp(): void
    {
        parent::setUp();
        $this->menu = new RestrictedMenu();
        $this->shoppers = [new Shoppers(), new Shoppers()];
        $config = $this->_objectManager->get(MutableScopeConfigInterface::class);
        $config->setValue(Config::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, 'default');
        $this->_objectManager->removeSharedInstance(Config::class);
        $this->_objectManager->get(CacheInterface::class)->clean([CacheTag::SENTINEL]);
        $types = $this->_objectManager->get(TypeListInterface::class);
        foreach (['block_html', 'full_page', 'layout'] as $type) {
            $types->cleanType($type);
        }
        $theme = $this->_objectManager->get(ThemeCollectionFactory::class)->create()
            ->getThemeByFullPath('frontend/Hyva/default-csp');
        $config->setValue('design/theme/theme_id', (string) $theme->getId(), ScopeInterface::SCOPE_STORE, 'default');
        $this->_objectManager->get(DesignInterface::class)->setDesignTheme($theme, 'frontend');
        $this->withPanelQuery(true);
    }

    protected function tearDown(): void
    {
        $this->menu->delete();
        RestrictedMenu::asAdmin(function (): void {
            foreach ($this->shoppers as $shoppers) {
                $shoppers->delete();
            }
        });
        parent::tearDown();
    }

    public function testEveryCustomerGroupHasItsOwnValuesAndItsShoppersShareThem(): void
    {
        $this->needPermissions();
        $this->menu->create();
        [$some, $others] = $this->shoppers;

        $versions = $groups = [];
        foreach ([Shoppers::GUEST, Shoppers::RETAIL, Shoppers::TRADE] as $group) {
            $menu = $this->menuOf($some, $group);
            $versions[$group] = $this->value($menu, self::VERSION);
            $groups[$group] = $this->value($menu, self::GROUP);
        }
        self::assertCount(3, array_unique($versions), 'two groups have one marker');
        self::assertCount(3, array_unique($groups), 'two groups have one hash');
        self::assertSame(3, substr_count($menu, '="onLeave"'), 'the menu does not notice that the shopper leaves');

        $another = $this->menuOf($others, Shoppers::TRADE);
        self::assertSame($versions[Shoppers::TRADE], $this->value($another, self::VERSION));
        self::assertSame($groups[Shoppers::TRADE], $this->value($another, self::GROUP));
    }

    public function testAnotherCurrencyIsAnotherVersionForTheSameGroup(): void
    {
        $this->needPermissions();
        $this->menu->create();

        $dollars = $this->menuOf($this->shoppers[0], Shoppers::TRADE);
        $euros = $this->menuOf($this->shoppers[0], Shoppers::TRADE, 'EUR');

        self::assertNotSame($this->value($dollars, self::VERSION), $this->value($euros, self::VERSION));
        self::assertSame($this->value($dollars, self::GROUP), $this->value($euros, self::GROUP));
    }

    /** The vary string is the value of a cookie that a script may not read. */
    public function testThePageDoesNotTellTheVaryString(): void
    {
        $this->needPermissions();
        $this->menu->create();

        $menu = $this->menuOf($this->shoppers[0], Shoppers::TRADE);
        $vary = (string) $this->_objectManager->get(HttpContext::class)->getVaryString();

        self::assertMatchesRegularExpression('/^[0-9a-f]{64}\z/', $vary, 'control: a customer has a vary string');
        self::assertStringNotContainsString($vary, $menu);
    }

    /**
     * @return array<string, array{int, bool}>
     */
    public static function answers(): array
    {
        return [
            'the page of a guest' => [Shoppers::GUEST, false],
            'the page of a trade customer' => [Shoppers::TRADE, false],
            'the header menu that Varnish asks for, a guest' => [Shoppers::GUEST, true],
            'the header menu that Varnish asks for, a trade customer' => [Shoppers::TRADE, true],
        ];
    }

    /**
     * The group is the one that Adobe Commerce filtered the menu of this answer for. The marker is made from what the
     * page cache tells its versions apart by, once the answer is complete: the shoppers who share a kept page share the
     * marker, and nobody else has it.
     */
    #[DataProvider('answers')]
    public function testARealAnswerNamesTheGroupOfItsMenu(int $group, bool $fragment): void
    {
        $this->needPermissions();
        $this->menu->create();
        $this->shoppers[0]->signIn($group);
        // Signing in put the group here too; on a real page Magento does, from the session.
        $this->_objectManager->get(HttpContext::class)->_resetState();
        if ($fragment) {
            VarnishPurges::useVarnish();
            $this->getRequest()->setParams([
                'blocks' => '["topmenu_generic"]',
                'handles' => $this->_objectManager->get(Base64Json::class)->serialize(['default', 'hyva_default']),
            ]);
        }
        NextRequest::begin();
        $this->dispatch($fragment ? '/page_cache/block/esi' : '/');

        $body = (string) $this->getResponse()->getBody();
        self::assertSame(
            $group === Shoppers::TRADE ? RestrictedMenu::FOR_TRADE : RestrictedMenu::FOR_ALL,
            RestrictedMenu::namesIn($body),
            'control: the menu is not that of the group'
        );
        $menu = $this->rootOf($body);
        self::assertSame(
            $this->_objectManager->get(CustomerGroupHash::class)->of($group),
            $this->value($menu, self::GROUP)
        );
        $vary = (string) $this->_objectManager->get(HttpContext::class)->getVaryString();
        self::assertTrue($vary !== '' || $group === Shoppers::GUEST, 'control: a customer has a vary string');
        self::assertSame(hash('sha256', 'default|' . $vary), $this->value($menu, self::VERSION));
    }

    /** On Magento Open Source, and on Adobe Commerce with the permissions off. */
    public function testWithoutPermissionsThePageSaysNothing(): void
    {
        $this->menu->create(true, false);
        $menu = $this->menuOf($this->shoppers[0], Shoppers::TRADE);

        self::assertNotNull($this->value($menu, 'data-graphql-url'), 'control: this is not the root of the menu');
        self::assertNull($this->value($menu, self::VERSION));
        self::assertNull($this->value($menu, self::GROUP));
        self::assertStringNotContainsString('onLeave', $menu, 'the script listens for nothing');
    }

    /** Without the GraphQL companion the menu asks for no panel. */
    public function testWithoutTheGraphQlCompanionThePageSaysNothing(): void
    {
        $this->needPermissions();
        $this->menu->create();
        $this->withPanelQuery(false);
        $menu = $this->menuOf($this->shoppers[0], Shoppers::TRADE);

        self::assertNull($this->value($menu, 'data-graphql-url'), 'control: the companion is there');
        self::assertNull($this->value($menu, self::VERSION));
        self::assertNull($this->value($menu, self::GROUP));
    }

    private function needPermissions(): void
    {
        if (!CategoryPermissions::exist()) {
            self::markTestSkipped(CategoryPermissions::NOT_HERE);
        }
    }

    /** A store with or without the GraphQL companion, whichever this install is. */
    private function withPanelQuery(bool $installed): void
    {
        $modules = $this->createStub(Manager::class);
        $modules->method('isEnabled')->willReturn($installed);
        $this->_objectManager->removeSharedInstance(MenuSettings::class);
        $this->_objectManager->addSharedInstance(
            new MenuSettings(
                $this->_objectManager->get(Config::class),
                $modules,
                $this->_objectManager->get(Availability::class)
            ),
            MenuSettings::class
        );
    }

    /** The opening tag of the desktop menu on a page of this shopper. */
    private function menuOf(Shoppers $shoppers, int $group, string $currency = ''): string
    {
        $shoppers->signIn($group);
        if ($currency !== '') {
            $this->_objectManager->get(HttpContext::class)->setValue(HttpContext::CONTEXT_CURRENCY, $currency, 'USD');
        }
        NextRequest::begin();
        $page = $this->_objectManager->get(PageFactory::class)->create(false, ['isIsolated' => true]);
        $page->getConfig()->setPageLayout('1column');
        $page->addHandle(['default', 'hyva_default', 'cms_index_index']);
        $block = $page->getLayout()->getBlock('topmenu_generic');
        self::assertNotFalse($block);

        return $this->rootOf($block->toHtml());
    }

    private function rootOf(string $html): string
    {
        $start = strpos($html, 'x-data="megaMenuDesktop"');
        self::assertNotFalse($start, 'no desktop menu');

        return substr($html, $start, (int) strpos($html, '>', $start) - $start);
    }

    /** The value of an attribute, or null without it. */
    private function value(string $tag, string $attribute): ?string
    {
        return preg_match('/\s' . $attribute . '="([^"]*)"/', $tag, $match) === 1 ? $match[1] : null;
    }
}
