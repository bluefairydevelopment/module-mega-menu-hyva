<?php

/**
 * Copyright © 2026 Blue Fairy Development. All rights reserved.
 */

declare(strict_types=1);

namespace BlueFairy\MegaMenuHyva\Test\Integration\Controller;

use BlueFairy\MegaMenu\Model\CacheTag;
use BlueFairy\MegaMenu\Model\Config;
use BlueFairy\MegaMenu\Test\Integration\Helper\StorefrontMenu;
use BlueFairy\MegaMenu\ViewModel\Navigation;
use Hyva\Theme\Model\ViewModelRegistry;
use Magento\Framework\App\Cache\TypeListInterface;
use Magento\Framework\App\CacheInterface;
use Magento\Framework\App\Config\MutableScopeConfigInterface;
use Magento\Framework\Serialize\Serializer\Base64Json;
use Magento\Framework\View\DesignInterface;
use Magento\Framework\View\LayoutInterface;
use Magento\Store\Model\ScopeInterface;
use Magento\TestFramework\TestCase\AbstractController;
use Magento\Theme\Model\ResourceModel\Theme\CollectionFactory as ThemeCollectionFactory;
use PHPUnit\Framework\Attributes\CoversNothing;

/**
 * A page with the menu, or with Varnish the menu's own fragment, carries the menu's cache tags in
 * X-Magento-Tags. Without them a saved menu row leaves every cached page as it was.
 *
 * @magentoAppArea frontend
 * @magentoDbIsolation enabled
 * @magentoAppIsolation enabled
 */
#[CoversNothing]
class TheMenusCacheTagsReachTheResponseTest extends AbstractController
{
    private const HYVA_THEME = 'frontend/Hyva/default-csp';

    protected function setUp(): void
    {
        parent::setUp();
        $this->_objectManager->removeSharedInstance(Config::class);
        $this->_objectManager->get(CacheInterface::class)->clean([CacheTag::SENTINEL]);
        $types = $this->_objectManager->get(TypeListInterface::class);
        foreach (['block_html', 'full_page', 'layout'] as $type) {
            $types->cleanType($type);
        }

        $theme = $this->_objectManager->get(ThemeCollectionFactory::class)->create()
            ->getThemeByFullPath(self::HYVA_THEME);
        self::assertNotNull($theme->getId(), self::HYVA_THEME . ' is not registered on this install');
        $this->_objectManager->get(MutableScopeConfigInterface::class)->setValue(
            'design/theme/theme_id',
            (string) $theme->getId(),
            ScopeInterface::SCOPE_STORE,
            'default'
        );
        $this->_objectManager->get(DesignInterface::class)->setDesignTheme($theme, 'frontend');
    }

    /** @return string[] the cache tags of the answer */
    private function tags(): array
    {
        $header = $this->getResponse()->getHeader('X-Magento-Tags');

        return $header ? explode(',', $header->getFieldValue()) : [];
    }

    /**
     * @magentoConfigFixture current_store bluefairy_megamenu/general/enabled 1
     * @magentoCache full_page enabled
     */
    public function testThePageCarriesTheTagsOfTheMenu(): void
    {
        $item = StorefrontMenu::create()['item'];
        $this->dispatch('/');

        self::assertStringContainsString('x-data="megaMenuDesktop"', (string) $this->getResponse()->getBody());
        self::assertContains(CacheTag::SENTINEL, $this->tags());
        self::assertContains(CacheTag::ITEM_PREFIX . $item->getEntityId(), $this->tags());

        // The registry gives the instance the layout gives: one tree, read once.
        self::assertSame(
            $this->_objectManager->get(LayoutInterface::class)->getBlock('topmenu_desktop')->getData('viewModel'),
            $this->_objectManager->get(ViewModelRegistry::class)->require(Navigation::class)
        );
    }

    /**
     * The menu is a fragment of its own there: a page with its tags would be purged with each menu change.
     *
     * @magentoConfigFixture current_store bluefairy_megamenu/general/enabled 1
     * @magentoConfigFixture default/system/full_page_cache/caching_application 2
     * @magentoCache full_page enabled
     * @magentoCache block_html enabled
     */
    public function testWithVarnishThePageLeavesTheTagsToTheFragment(): void
    {
        StorefrontMenu::create();
        $this->dispatch('/');

        self::assertMatchesRegularExpression(
            '#<esi:include src="[^>]*topmenu_generic#',
            (string) $this->getResponse()->getBody(),
            'the menu is not a fragment: this checks nothing'
        );
        self::assertNotSame([], $this->tags(), 'the page has no tags at all');
        self::assertNotContains(CacheTag::SENTINEL, $this->tags());
    }

    /**
     * @magentoConfigFixture current_store bluefairy_megamenu/general/enabled 1
     * @magentoConfigFixture default/system/full_page_cache/caching_application 2
     * @magentoCache full_page enabled
     * @magentoCache block_html enabled
     */
    public function testWithVarnishTheFragmentCarriesTheTagsOfTheMenu(): void
    {
        $item = StorefrontMenu::create()['item'];
        $this->getRequest()->setParams([
            'blocks' => '["topmenu_generic"]',
            'handles' => $this->_objectManager->get(Base64Json::class)->serialize(['default', 'hyva_default']),
        ]);
        $this->dispatch('/page_cache/block/esi');

        self::assertStringContainsString('x-data="megaMenuDesktop"', (string) $this->getResponse()->getBody());
        self::assertContains(CacheTag::SENTINEL, $this->tags());
        self::assertContains(CacheTag::ITEM_PREFIX . $item->getEntityId(), $this->tags());
    }
}
