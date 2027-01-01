<?php

/**
 * Copyright © 2026 Blue Fairy Development. All rights reserved.
 */

declare(strict_types=1);

namespace BlueFairy\MegaMenuHyva\Test\Integration\Controller;

use BlueFairy\MegaMenu\Test\Integration\Helper\StorefrontMenu;
use BlueFairy\MegaMenuHyva\Test\Integration\Helper\ThemeOfTheStore;
use Magento\Cms\Model\PageFactory;
use Magento\Framework\View\DesignInterface;
use Magento\Framework\View\LayoutInterface;
use Magento\TestFramework\TestCase\AbstractController;
use Magento\Theme\Model\ResourceModel\Theme\CollectionFactory as ThemeCollectionFactory;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * M2MAP-1340: Hyvä looks for the marks of Page Builder in the HTML of every block, and gives a page the scripts for
 * what it finds. The menu is on every page and its script names such marks: Hyvä must not take them for content.
 *
 * @magentoAppArea frontend
 * @magentoDbIsolation enabled
 * @magentoAppIsolation enabled
 */
#[CoversNothing]
class APlainPageLoadsNoPageBuilderScriptTest extends AbstractController
{
    /** Hyvä's functions for buttons of the same size, for sliders, and for what shows under the pointer. */
    private const SCRIPTS = ['equalizeButtonWidths', 'initSliderCarousel', 'applyShowOnHover'];

    protected function setUp(): void
    {
        parent::setUp();
        ThemeOfTheStore::set(ThemeOfTheStore::HYVA);
        $theme = $this->_objectManager->get(ThemeCollectionFactory::class)->create()
            ->getThemeByFullPath(ThemeOfTheStore::HYVA);
        $this->_objectManager->get(DesignInterface::class)->setDesignTheme($theme, 'frontend');
    }

    /**
     * The content of a page, and the scripts that belong to it.
     *
     * @return array<string, array{string, string[]}>
     */
    public static function pages(): array
    {
        return [
            'plain' => ['<p>Open every day</p>', []],
            'control: a slider and buttons' => [
                '<div data-content-type="slider" data-appearance="default" data-element="main"></div>'
                    . '<div data-content-type="buttons" data-appearance="inline" data-same-width="true"'
                    . ' data-element="main"></div>',
                self::SCRIPTS,
            ],
        ];
    }

    /**
     * @dataProvider pages
     * @param string $content
     * @param string[] $expected
     */
    #[DataProvider('pages')]
    public function testAPageHasTheScriptsOfItsOwnContentOnly(string $content, array $expected): void
    {
        StorefrontMenu::create();
        $this->_objectManager->get(PageFactory::class)->create()->setData([
            'identifier' => 'm1340-page',
            'title' => 'M1340 page',
            'is_active' => 1,
            'stores' => [0],
            'page_layout' => '1column',
            'content' => $content,
        ])->save();

        $this->dispatch('/m1340-page');
        $body = (string) $this->getResponse()->getBody();

        self::assertStringContainsString('M1340 page', $body, 'control: another page');
        self::assertStringContainsString('x-data="megaMenuDesktop"', $body, 'control: the mega menu is not there');
        self::assertSame(
            $expected,
            array_values(array_filter(self::SCRIPTS, static fn (string $name): bool => str_contains($body, $name)))
        );
    }

    /** Every mark that the theme looks for, not only those of the three scripts. */
    public function testNoMarkOfTheThemeIsInTheMenu(): void
    {
        StorefrontMenu::create();
        $this->dispatch('/');
        $layout = $this->_objectManager->get(LayoutInterface::class);
        $marks = array_column(
            (array) $layout->getBlock('page-js-dependencies')->getData('blockOutputPatternMap'),
            'regex'
        );
        self::assertGreaterThanOrEqual(7, count($marks), 'control: the marks of the theme were not found');

        $menu = (string) $layout->getBlock('topmenu_generic')->toHtml();
        self::assertStringContainsString('x-data="megaMenuDesktop"', $menu, 'control: not the mega menu');
        self::assertStringContainsString('x-data="megaMenuMobile"', $menu, 'control: not the mega menu of a phone');
        self::assertSame(
            [],
            array_values(array_filter($marks, static fn (string $mark): bool => preg_match($mark, $menu) !== 0))
        );
    }
}
