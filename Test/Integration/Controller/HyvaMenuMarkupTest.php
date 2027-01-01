<?php

/**
 * Copyright © 2026 Blue Fairy Development. All rights reserved.
 */

declare(strict_types=1);

namespace BlueFairy\MegaMenuHyva\Test\Integration\Controller;

use BlueFairy\MegaMenu\Api\ChildOverrideRepositoryInterface;
use BlueFairy\MegaMenu\Api\Data\ChildOverrideInterfaceFactory;
use BlueFairy\MegaMenu\Api\MegaMenuRepositoryInterface;
use BlueFairy\MegaMenu\Model\CacheTag;
use BlueFairy\MegaMenu\Model\CatalogPermissions\Availability;
use BlueFairy\MegaMenu\Model\Config;
use BlueFairy\MegaMenu\Test\Integration\Helper\StorefrontMenu;
use BlueFairy\MegaMenuHyva\ViewModel\MenuSettings;
use Magento\Framework\App\Cache\TypeListInterface;
use Magento\Framework\App\CacheInterface;
use Magento\Framework\App\Config\MutableScopeConfigInterface;
use Magento\Framework\Module\Manager;
use Magento\Framework\UrlInterface;
use Magento\Framework\View\DesignInterface;
use Magento\Store\Model\ScopeInterface;
use Magento\TestFramework\TestCase\AbstractController;
use Magento\Theme\Model\ResourceModel\Theme\CollectionFactory as ThemeCollectionFactory;
use PHPUnit\Framework\Attributes\CoversNothing;

/**
 * What both Hyvä menus print for a category with a panel, before any script runs.
 *
 * @magentoAppArea frontend
 * @magentoDbIsolation enabled
 * @magentoAppIsolation enabled
 */
#[CoversNothing]
class HyvaMenuMarkupTest extends AbstractController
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

    /** The menus of the home page, decoded: a label without a colour, a child with a URL and badge of its own. */
    private function menus(): string
    {
        $menu = StorefrontMenu::create();
        $item = $menu['item'];
        $item->setLabelColor('');
        $this->_objectManager->get(MegaMenuRepositoryInterface::class)->save($item);
        $override = $this->_objectManager->get(ChildOverrideInterfaceFactory::class)->create();
        $override->setParentMegamenuItemId((int) $item->getEntityId())->setCategoryId($menu['child_id'])
            ->setStoreId(1)->setLabelText('Own badge')->setLabelColor('#00aa00')->setCustomUrl('/own-address');
        $this->_objectManager->get(ChildOverrideRepositoryInterface::class)->save($override);

        $this->dispatch('/');

        return html_entity_decode((string) $this->getResponse()->getBody(), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    /** A store with or without the GraphQL companion, whichever this install is. */
    private function withPanelQuery(bool $installed): void
    {
        $modules = $this->createStub(Manager::class);
        $modules->method('isEnabled')->willReturn($installed);
        $this->_objectManager->addSharedInstance(
            new MenuSettings(
                $this->_objectManager->get(Config::class),
                $modules,
                $this->_objectManager->get(Availability::class)
            ),
            MenuSettings::class
        );
    }

    /** One of the menus: from its component to the end of its nav. */
    private function menu(string $body, string $component): string
    {
        $start = strpos($body, 'x-data="' . $component . '"');
        self::assertNotFalse($start, $component . ' is not on the page');

        return substr($body, $start, (int) strpos($body, '</nav>', $start) - $start);
    }

    /**
     * @magentoConfigFixture current_store bluefairy_megamenu/general/enabled 1
     */
    public function testWithoutTheGraphQlCompanionTheDesktopMenuHasNoAddressToAsk(): void
    {
        $this->withPanelQuery(false);
        $menu = $this->menu($this->menus(), 'megaMenuDesktop');

        self::assertStringNotContainsString('data-graphql-url', $menu);
        self::assertStringContainsString('<div class="megamenu-panel-fallback">', $menu, 'no plain links to show');
    }

    /**
     * @magentoConfigFixture current_store bluefairy_megamenu/general/enabled 1
     */
    public function testTheDesktopMenu(): void
    {
        $this->withPanelQuery(true);
        $menu = $this->menu($this->menus(), 'megaMenuDesktop');

        $root = substr($menu, 0, (int) strpos($menu, '>'));
        self::assertStringContainsString(
            'data-graphql-url="' . $this->_objectManager->get(UrlInterface::class)->getUrl('graphql') . '"',
            $root
        );
        self::assertStringNotContainsString('x-cloak', $root, 'the bar is hidden until Alpine starts');
        self::assertMatchesRegularExpression(
            '#<div\s+id="megamenu-panel-[^>]*\sx-cloak#',
            $menu,
            'a panel shows before Alpine starts'
        );
        self::assertMatchesRegularExpression(
            '#<div class="megamenu-panel-fallback">.*?<a\s+href="/own-address"[^>]*>\s*<span>'
            . StorefrontMenu::CHILD_NAME . '</span>\s*<span[^>]*background-color: \#00aa00[^>]*>Own badge</span>#s',
            $menu,
            'the plain links do not have the child\'s own URL and badge'
        );
        self::assertMatchesRegularExpression(
            '#:src="panel\.featured\.image_url"\s+alt="' . StorefrontMenu::PARENT_NAME . '"#',
            $menu,
            'the link of the featured picture has no name'
        );
    }

    /**
     * M2MAP-1252: whether a widget prints anything is known only with the panel, so the item has its link with it.
     *
     * @magentoConfigFixture current_store bluefairy_megamenu/general/enabled 1
     */
    public function testAnItemWithoutSubcategoriesCarriesItsLinkForAnEmptyPanel(): void
    {
        $this->withPanelQuery(true);
        StorefrontMenu::createWithOnlyABlock('{{widget type="Magento\\Cms\\Block\\Widget\\Block" block_id="0"}}');
        $this->dispatch('/');
        $menu = $this->menu((string) $this->getResponse()->getBody(), 'megaMenuDesktop');

        self::assertMatchesRegularExpression(
            '#<button[^>]*\sx-effect="becomeLink"[^>]*>.*?</button>\s*<template data-megamenu-plain-link>\s*'
            . '<a\s+href="[^"]*/m688-block-[^"]*"\s+class="level-0 [^"]*"\s*>\s*' . StorefrontMenu::PARENT_NAME
            . '\s*</a>\s*</template>#s',
            $menu
        );
    }

    /**
     * M2MAP-1252: with subcategories there is always something to open.
     *
     * @magentoConfigFixture current_store bluefairy_megamenu/general/enabled 1
     */
    public function testAnItemWithSubcategoriesNeverBecomesALink(): void
    {
        $this->withPanelQuery(true);
        $menu = $this->menu($this->menus(), 'megaMenuDesktop');

        self::assertStringContainsString('data-megamenu-panel', $menu, 'control: there is no item with a panel');
        self::assertStringNotContainsString('becomeLink', $menu);
        self::assertStringNotContainsString('data-megamenu-plain-link', $menu);
    }

    /**
     * M2MAP-1252: a block whose only row is hidden in Page Builder is known before anybody asks for the panel.
     *
     * @magentoConfigFixture current_store bluefairy_megamenu/general/enabled 1
     */
    public function testAnItemWhoseBlockIsAllHiddenIsALink(): void
    {
        $this->withPanelQuery(true);
        StorefrontMenu::createWithOnlyABlock(
            '<div data-content-type="row" data-pb-style="M1252"><p>Until Friday</p></div>'
            . '<style>#html-body [data-pb-style=M1252]{display:none}</style>'
        );
        $this->dispatch('/');
        $menu = $this->menu((string) $this->getResponse()->getBody(), 'megaMenuDesktop');

        self::assertMatchesRegularExpression('#<a\s+href="[^"]*/m688-block-[^"]*"\s+class="level-0 #', $menu);
        self::assertStringNotContainsString('data-megamenu-panel', $menu);
    }

    /**
     * @magentoConfigFixture current_store bluefairy_megamenu/general/enabled 1
     */
    public function testThePhoneMenu(): void
    {
        $menu = $this->menu($this->menus(), 'megaMenuMobile');

        self::assertMatchesRegularExpression('#<dialog\s+aria-label="Main menu"#', $menu);
        self::assertMatchesRegularExpression(
            '#<span class="[^"]*text-white" style="background-color: \#2563eb;[^"]*">'
            . '<span class="megamenu-label-icon" aria-hidden="true"><svg.*?</span>New</span>#s',
            $menu,
            'the badge has no blue background or no icon'
        );
    }
}
