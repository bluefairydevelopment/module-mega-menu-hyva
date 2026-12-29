<?php

/**
 * Copyright © 2026 Blue Fairy Development. All rights reserved.
 */

declare(strict_types=1);

namespace BlueFairy\MegaMenuHyva\Test\Integration\Controller;

use BlueFairy\MegaMenu\Model\CacheTag;
use BlueFairy\MegaMenu\Model\Config;
use BlueFairy\MegaMenu\Test\Integration\Helper\NextRequest;
use BlueFairy\MegaMenu\Test\Integration\Helper\StorefrontMenu;
use Magento\Framework\App\Cache\TypeListInterface;
use Magento\Framework\App\CacheInterface;
use Magento\Framework\App\Config\MutableScopeConfigInterface;
use Magento\Framework\View\DesignInterface;
use Magento\Framework\View\LayoutInterface;
use Magento\Framework\View\Result\PageFactory;
use Magento\Store\Model\ScopeInterface;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\TestFramework\ObjectManager;
use Magento\Theme\Model\ResourceModel\Theme\CollectionFactory as ThemeCollectionFactory;
use Magento\Widget\Model\Layout\Update as LayoutUpdate;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * With Enable Mega Menu at No a Hyvä store has the menu it has without this package: Hyvä's templates, desktop and
 * phone, and Hyvä's block cache. The switch is read per store view, and the block cache never answers with the
 * menu of the other setting. With Yes, a theme that names a template of its own for one of the menus keeps it.
 *
 * @magentoAppArea frontend
 * @magentoDbIsolation enabled
 * @magentoAppIsolation enabled
 * @magentoCache block_html enabled
 */
#[CoversNothing]
class HyvasOwnMenuWhileTheMegaMenuIsOffTest extends TestCase
{
    private const HYVA_THEME = 'frontend/Hyva/default-csp';

    private const HYVAS_TEMPLATES = [
        'topmenu_desktop' => 'Magento_Theme::html/header/menu/desktop.phtml',
        'topmenu_mobile' => 'Magento_Theme::html/header/menu/mobile.phtml',
    ];

    private ObjectManager $objectManager;

    protected function setUp(): void
    {
        /** @var ObjectManager $objectManager */
        $objectManager = Bootstrap::getObjectManager();
        $this->objectManager = $objectManager;
        $this->objectManager->get(CacheInterface::class)->clean([CacheTag::SENTINEL]);
        $types = $this->objectManager->get(TypeListInterface::class);
        foreach (['block_html', 'layout'] as $type) {
            $types->cleanType($type);
        }
        $theme = $this->objectManager->get(ThemeCollectionFactory::class)->create()
            ->getThemeByFullPath(self::HYVA_THEME);
        self::assertNotNull($theme->getId(), self::HYVA_THEME . ' is not registered on this install');
        $this->objectManager->get(DesignInterface::class)->setDesignTheme($theme, 'frontend');
    }

    protected function tearDown(): void
    {
        // The merged layout is cached, and the database row a test added to it is gone after the test.
        $this->objectManager->get(TypeListInterface::class)->cleanType('layout');
        parent::tearDown();
    }

    /** The layout of a page asked for now, with the mega menu on or off for this store view. */
    private function page(bool $enabled): LayoutInterface
    {
        $this->objectManager->get(MutableScopeConfigInterface::class)
            ->setValue(Config::XML_PATH_ENABLED, $enabled ? '1' : '0', ScopeInterface::SCOPE_STORE, 'default');
        $this->objectManager->get(Config::class)->_resetState();
        NextRequest::begin();

        // A layout of its own: the shared one keeps what it has rendered before.
        $page = $this->objectManager->get(PageFactory::class)->create(false, ['isIsolated' => true]);
        $page->getConfig()->setPageLayout('1column');
        $page->addHandle(['default', 'hyva_default', 'cms_index_index']);

        return $page->getLayout();
    }

    /** What the header prints for the menu, on desktop and phone. */
    private function menu(LayoutInterface $layout): string
    {
        $block = $layout->getBlock('topmenu_generic');
        self::assertNotFalse($block, 'the page has no Hyvä menu');

        return self::withoutRandomParts((string) $block->toHtml());
    }

    /** Hyvä names its phone and desktop scripts by chance, and gives them the nonce of the request. */
    private static function withoutRandomParts(string $html): string
    {
        return (string) preg_replace(['/_[0-9a-f]{13}\b/', '/ nonce="[^"]*"/'], ['_id', ''], $html);
    }

    private function assertHyvasOwnMenu(LayoutInterface $layout, string $when): void
    {
        $menu = $this->menu($layout);
        self::assertStringContainsString(StorefrontMenu::PARENT_NAME, $menu, $when . ': the category is missing');
        foreach (self::HYVAS_TEMPLATES as $name => $template) {
            $block = $layout->getBlock($name);
            $own = trim(self::withoutRandomParts($block->fetchView($block->getTemplateFile($template))));
            self::assertStringContainsString(StorefrontMenu::PARENT_NAME, $own, 'control: Hyvä prints the category');
            self::assertStringContainsString($own, $menu, $when . ': ' . $name . ' is not as Hyvä prints it');
        }
        self::assertStringContainsString('x-data="initMenuDesktop', $menu, $when . ': no desktop menu of Hyvä');
        self::assertStringContainsString('x-data="initMobileMenu', $menu, $when . ': no phone menu of Hyvä');
        self::assertMatchesRegularExpression(
            '#<a\s+href="[^"]*m688-parent-[^"]*"\s+class="level-0[^>]*>\s*' . StorefrontMenu::PARENT_NAME . '\s*</a>#',
            html_entity_decode($menu, ENT_QUOTES | ENT_HTML5),
            $when . ': a category with subcategories is no link'
        );
        self::assertStringNotContainsString('megaMenu', $menu, $when);
        self::assertStringNotContainsString('megamenu', $menu, $when);
        self::assertNotNull(
            $layout->getBlock('topmenu_generic')->getData('cache_lifetime'),
            $when . ': Hyvä\'s block cache is off'
        );
    }

    private function assertTheMegaMenu(LayoutInterface $layout, string $when): void
    {
        $menu = $this->menu($layout);
        self::assertStringContainsString('x-data="megaMenuDesktop"', $menu, $when);
        self::assertStringContainsString('x-data="megaMenuMobile"', $menu, $when);
        self::assertStringContainsString('class="megamenu-see-all', $menu, $when);
        self::assertNull(
            $layout->getBlock('topmenu_generic')->getData('cache_lifetime'),
            $when . ': a cached copy would carry the nonce of an earlier request'
        );
    }

    public function testSwitchingTheMegaMenuShowsAtOnceAndOffIsHyvasOwnMenu(): void
    {
        StorefrontMenu::create();

        $this->assertHyvasOwnMenu($this->page(false), 'off');
        $this->assertTheMegaMenu($this->page(true), 'switched on');
        $this->assertHyvasOwnMenu($this->page(false), 'switched off again');
    }

    /**
     * The block a theme gives a template of its own, how Hyvä's menu there starts, how ours does, and how the mega
     * menu in the other block starts.
     *
     * @return array<string, array{string, string, string, string}>
     */
    public static function menusOfATheme(): array
    {
        $desktop = 'x-data="megaMenuDesktop"';
        $phone = 'x-data="megaMenuMobile"';

        return [
            'phone' => ['topmenu_mobile', 'x-data="initMobileMenu', $phone, $desktop],
            'desktop' => ['topmenu_desktop', 'x-data="initMenuDesktop', $desktop, $phone],
        ];
    }

    /**
     * A theme's hyva_default.xml is merged after this module's. The row in the database stands for it: Magento merges
     * that after the files of the same handle.
     */
    #[DataProvider('menusOfATheme')]
    public function testWithTheMegaMenuOnATemplateTheThemeNamesWins(
        string $block,
        string $themes,
        string $ours,
        string $other
    ): void {
        StorefrontMenu::create();
        $this->objectManager->create(LayoutUpdate::class)->setData([
            'handle' => 'hyva_default',
            'xml' => '<body><referenceBlock name="' . $block . '" template="' . self::HYVAS_TEMPLATES[$block]
                . '"/></body>',
            'sort_order' => 0,
            'store_id' => 0,
            'theme_id' => $this->objectManager->get(DesignInterface::class)->getDesignTheme()->getId(),
            'is_temporary' => 0,
        ])->save();

        $menu = $this->menu($this->page(true));
        self::assertStringContainsString($themes, $menu, 'the template the theme names is not used');
        self::assertStringNotContainsString($ours, $menu, 'the mega menu took the place of the theme\'s template');
        self::assertStringContainsString($other, $menu, 'control: the mega menu is on in the other block');
    }
}
