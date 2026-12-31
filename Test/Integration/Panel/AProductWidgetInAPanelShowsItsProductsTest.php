<?php

/**
 * Copyright © 2026 Blue Fairy Development. All rights reserved.
 */

declare(strict_types=1);

namespace BlueFairy\MegaMenuHyva\Test\Integration\Panel;

use BlueFairy\MegaMenu\Test\Integration\Helper\ProductWidget;
use BlueFairy\MegaMenu\Test\Integration\Helper\RestrictedMenu;
use BlueFairy\MegaMenu\Test\Integration\Helper\Shoppers;
use BlueFairy\MegaMenuHyva\Test\Integration\Helper\HyvaCards;
use BlueFairy\MegaMenuHyva\Test\Integration\Helper\LoadedCards;
use BlueFairy\MegaMenuHyva\Test\Integration\Helper\OpensPanels;
use BlueFairy\MegaMenuHyva\Test\Integration\Helper\RenderedBlocks;
use BlueFairy\MegaMenuHyva\Test\Integration\Helper\ThemeOfTheStore;
use Magento\Bundle\Test\Fixture\Link as BundleLinkFixture;
use Magento\Bundle\Test\Fixture\Option as BundleOptionFixture;
use Magento\Bundle\Test\Fixture\Product as BundleFixture;
use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Catalog\Model\Product;
use Magento\Catalog\Test\Fixture\Product as ProductFixture;
use Magento\Framework\App\Config\MutableScopeConfigInterface;
use Magento\GraphQlCache\Controller\AbstractGraphqlCacheTest;
use Magento\Store\Model\ScopeInterface;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * M2MAP-1251: a CMS block in a panel has a product widget, and the store has a Hyvä theme. The panel shows each product
 * with the theme's own card, without what cannot work there. It showed no product at all.
 *
 * Category Permissions are off, also on Adobe Commerce.
 *
 * @magentoAppArea graphql
 * @magentoDbIsolation disabled
 * @magentoAppIsolation enabled
 * @magentoCache full_page enabled
 * @magentoCache block_html enabled
 */
#[CoversNothing]
class AProductWidgetInAPanelShowsItsProductsTest extends AbstractGraphqlCacheTest
{
    use OpensPanels;

    private const GRID = 'Magento_CatalogWidget::product/widget/content/grid.phtml';

    private const CAROUSEL = 'Magento_PageBuilder::catalog/product/widget/content/carousel.phtml';

    protected function setUp(): void
    {
        parent::setUp();
        $this->menu = new RestrictedMenu();
        $this->shoppers = new Shoppers();
        ThemeOfTheStore::set(ThemeOfTheStore::HYVA);
    }

    protected function tearDown(): void
    {
        try {
            $this->deleteWhatIsCommitted();
        } finally {
            parent::tearDown();
        }
    }

    public function testAGuestSeesEachProductWithItsPicturePriceAndLink(): void
    {
        [$desk, $cafe] = $this->addProducts('Desk lamp', 'Café & Crème lamp');
        $cards = $this->cardsFor(Shoppers::GUEST, $this->addPanel('M1251 Lamps', $this->widget($desk, $cafe)));

        self::assertEqualsCanonicalizing(['Desk lamp', 'Café & Crème lamp'], $cards->names());
        foreach ($cards->names() as $name) {
            self::assertSame('$10.00', $cards->price($name), $name);
            self::assertNotSame('', $cards->picture($name), $name . ' has no picture');
        }
        self::assertStringContainsString('/desk-lamp-', $cards->link('Desk lamp'));
        // What the layout of the theme tells the card to print.
        self::assertStringContainsString('data-sku="m1246-', $cards->markup('Desk lamp'));
        $cards->assertNothingDead();
    }

    /**
     * @magentoDataFixture Magento/Swatches/_files/configurable_product_visual_swatch_attribute.php
     */
    public function testAConfigurableProductHasNoSwatches(): void
    {
        $rendered = RenderedBlocks::listen();
        $cards = $this->cardsFor(
            Shoppers::GUEST,
            $this->addPanel('M1251 Configurable', $this->widget($this->idOf('configurable')))
        );

        self::assertSame(['Configurable Product'], $cards->names());
        self::assertSame('$150.00', $cards->price('Configurable Product'));
        self::assertStringNotContainsString('option 1', strtolower($cards->markup('Configurable Product')));
        $cards->assertNothingDead();
        // The clean-up would take the swatches out too, after all their options were read.
        self::assertContains('product_list_item', $rendered->names(), 'control: no card is seen');
        self::assertNotContains('category.product.type.details.renderers.configurable', $rendered->names());
    }

    /** Made with Magento's fixture classes: its file for a bundle takes ids that a store with sample data has already. */
    #[DataFixture(ProductFixture::class, ['sku' => 'm1251-part', 'price' => 10], 'part')]
    #[DataFixture(BundleLinkFixture::class, ['sku' => '$part.sku$'], 'link')]
    #[DataFixture(BundleOptionFixture::class, ['product_links' => ['$link$']], 'option')]
    #[DataFixture(
        BundleFixture::class,
        ['sku' => 'm1251-bundle', 'name' => 'M1251 bundle', '_options' => ['$option$']],
        'bundle'
    )]
    public function testABundleLinksToItsPageWithoutAConfigureButton(): void
    {
        $bundleId = (int) DataFixtureStorageManager::getStorage()->get('bundle')->getId();
        $cards = $this->cardsFor(Shoppers::GUEST, $this->addPanel('M1251 Bundle', $this->widget($bundleId)));

        self::assertSame(['M1251 bundle'], $cards->names());
        self::assertNotSame('no price', $cards->price('M1251 bundle'));
        self::assertStringContainsString('/m1251-bundle', $cards->link('M1251 bundle'));
        $text = $cards->text('M1251 bundle');
        self::assertStringNotContainsString('Configure', $text);
        self::assertStringContainsString('The price depends on the options', $text, 'the note for screen readers');
        $cards->assertNothingDead();
    }

    /**
     * @return array<string, array{string[]}>
     */
    public static function namesThatLookLikeMarkup(): array
    {
        return [
            'an element of Page Builder' => [
                ['a<!--<div data-content-type="html">&#39;&gt;&lt;b x-data x-init=alert(1)&gt;</div>-->'],
            ],
            'a style that two names make' => [
                ['b<!--</style>\'><b x-data x-init=alert(1)>-->', 'a"<!--<style>-->'],
            ],
            'an element' => [['Lamp <b x-data x-init=alert(1)>new</b>']],
        ];
    }

    /**
     * Whoever may edit a product must not get a script into the menu with it. The newest product comes first.
     *
     * @param string[] $products
     */
    #[DataProvider('namesThatLookLikeMarkup')]
    public function testTheNameOfAProductIsAlwaysText(array $products): void
    {
        $ids = $this->addProducts(...$products);
        $categoryId = $this->addPanel('M1251 Names', $this->widget(...$ids));

        $html = $this->blocksFor(Shoppers::GUEST, $categoryId)[$categoryId];

        self::assertStringContainsString('x-init=alert(1)&gt;', $html, 'control: the name is not in the answer');
        self::assertStringNotContainsString('<b ', $html, 'the name has become markup');
        $cards = new HyvaCards($html);
        // Magento shows an entity in a name as its character, on every page.
        self::assertEqualsCanonicalizing(
            array_map(static fn (string $name): string => html_entity_decode($name, ENT_QUOTES), $products),
            $cards->names()
        );
        $cards->assertNothingDead();
    }

    /** Stores > Configuration > Sales > Minimum Advertised Price, "Display Actual Price" on gesture: behind a button. */
    public function testAPriceBehindAButtonIsNotShown(): void
    {
        foreach (['enabled' => '1', 'display_price_type' => '1'] as $field => $value) {
            $this->objectManager->get(MutableScopeConfigInterface::class)
                ->setValue('sales/msrp/' . $field, $value, ScopeInterface::SCOPE_STORE, 'default');
        }
        [$cheap, $desk] = $this->addProducts('Cheap lamp', 'Desk lamp');
        RestrictedMenu::asAdmin(fn () => $this->objectManager->create(Product::class)->setStoreId(0)->load($cheap)
            ->setData('msrp', 15.0)->save());

        $cards = $this->cardsFor(Shoppers::GUEST, $this->addPanel('M1251 MAP', $this->widget($cheap, $desk)));

        self::assertStringNotContainsString('$', $cards->text('Cheap lamp'), 'a price without the lower one');
        self::assertStringNotContainsString('$10.00', $cards->markup('Cheap lamp'), 'the lower price is in the answer');
        self::assertSame('$10.00', $cards->price('Desk lamp'), 'control: a product without an advertised price');
        $cards->assertNothingDead();
    }

    public function testAProductOutOfStockSaysSo(): void
    {
        // For the shopper's store view, and for the admin's, in which the products are saved and indexed. A value for
        // the default scope would not reach either of them here.
        foreach (['default', 'admin'] as $store) {
            $this->objectManager->get(MutableScopeConfigInterface::class)
                ->setValue('cataloginventory/options/show_out_of_stock', '1', ScopeInterface::SCOPE_STORE, $store);
        }
        [$sold, $desk] = $this->addProducts('Sold lamp', 'Desk lamp');
        RestrictedMenu::asAdmin(fn () => $this->objectManager->create(Product::class)->setStoreId(0)->load($sold)
            ->setStockData(['use_config_manage_stock' => 0, 'manage_stock' => 1, 'is_in_stock' => 0, 'qty' => 0])
            ->save());

        $cards = $this->cardsFor(Shoppers::GUEST, $this->addPanel('M1251 Stock', $this->widget($sold, $desk)));

        self::assertStringContainsString('Out of stock', $cards->text('Sold lamp'));
        self::assertStringNotContainsString('Out of stock', $cards->text('Desk lamp'), 'control');
        $cards->assertNothingDead();
    }

    public function testThePageBuilderCarouselHasItsProducts(): void
    {
        $ids = $this->addProducts('Desk lamp', 'Floor lamp');
        $carousel = str_replace(self::GRID, self::CAROUSEL, ProductWidget::directive($ids));
        self::assertStringContainsString(self::CAROUSEL, $carousel, 'control: the widget has another template');
        $categoryId = $this->addPanel('M1251 Carousel', $this->addBlock($carousel));

        $html = $this->blocksFor(Shoppers::GUEST, $categoryId)[$categoryId];

        self::assertStringContainsString('data-track', $html, 'nothing to scroll the products in');
        $cards = new HyvaCards($html);
        self::assertEqualsCanonicalizing(['Desk lamp', 'Floor lamp'], $cards->names());
        $cards->assertNothingDead();
    }

    /** Hyvä's own slider, which a merchant puts into a block by its template. It asks the layout for the card itself. */
    public function testHyvasProductSliderHasItsProducts(): void
    {
        $ids = $this->addProducts('Desk lamp', 'Floor lamp', 'Another lamp');
        $skus = array_map(
            fn (int $id): string => $this->objectManager->create(Product::class)->load($id)->getSku(),
            array_slice($ids, 0, 2)
        );
        $slider = sprintf(
            '{{block class="Magento\Framework\View\Element\Template" title="Lamps" product_skus="%s"'
                . ' template="Magento_Catalog::product/slider/product-slider.phtml"}}',
            implode(',', $skus)
        );
        $categoryId = $this->addPanel('M1251 Slider', $this->addBlock($slider));

        $cards = $this->cardsFor(Shoppers::GUEST, $categoryId);

        self::assertEqualsCanonicalizing(['Desk lamp', 'Floor lamp'], $cards->names());
        self::assertSame('$10.00', $cards->price('Desk lamp'));
        $cards->assertNothingDeadInTheCards();
        // The slider itself has its arrows and its script's attributes: the menu takes them out in the browser.
        $scripts = array_count_values($cards->attributesForScripts());
        self::assertSame(1, $scripts['x-data'] ?? 0, 'the slider has one, and no card');
        self::assertSame(
            [],
            array_diff(array_keys($scripts), ['x-data', 'x-snap-slider.group-pager', 'x-defer', 'x-cloak']),
            'not of the slider'
        );
    }

    /** The search that all these tests end with finds what it is for, and nothing else. */
    public function testTheSearchForScriptsReadsTheTagsAsABrowserDoes(): void
    {
        $html = '<img alt="write to us @home or :here, x-ray on=1 > 2" src="a.png"><p title=\'a "@b" c\'>x-data="a"</p>'
            . '<a title="1 > 0" x-data="b"><i class="c"@click="d" :class="e" onclick=f x-on:keyup="g">A</i></a>';

        self::assertSame(
            ['x-data', '@click', ':class', 'onclick', 'x-on:keyup'],
            (new HyvaCards($html))->attributesForScripts()
        );
    }

    public function testSeveralPanelsInOneRequestHaveTheirProducts(): void
    {
        $loaded = LoadedCards::count();
        [$desk, $floor] = $this->addProducts('Desk lamp', 'Floor lamp');
        $shared = $this->widget($desk);
        // The menu asks for one panel at a time; another client can ask for several, also for a block of text first.
        $text = $this->addPanel('M1251 Text', $this->addBlock('<p>New lamps</p>'));
        $first = $this->addPanel('M1251 First', $shared);
        $second = $this->addPanel('M1251 Second', $shared);
        $other = $this->addPanel('M1251 Other', $this->widget($floor));

        $names = array_map(
            static fn (string $html): array => (new HyvaCards($html))->names(),
            $this->blocksFor(Shoppers::GUEST, $text, $first, $second, $other)
        );

        self::assertSame(
            [$text => [], $first => ['Desk lamp'], $second => ['Desk lamp'], $other => ['Floor lamp']],
            $names
        );
        self::assertSame(1, $loaded->times(), 'loaded once for all panels');
    }

    /**
     * @return array<string, array{int[]}>
     */
    public static function orders(): array
    {
        return [
            'trade first' => [[Shoppers::TRADE, Shoppers::GUEST, Shoppers::RETAIL, Shoppers::TRADE]],
            'guest first' => [[Shoppers::GUEST, Shoppers::RETAIL, Shoppers::TRADE, Shoppers::GUEST]],
        ];
    }

    /**
     * The lamp is $10.00, and $6.00 for trade customers. The card has a key of its own in the block cache.
     *
     * @param int[] $groups
     */
    #[DataProvider('orders')]
    public function testEachCustomerGroupSeesItsOwnPrice(array $groups): void
    {
        [$lamp] = $this->addProducts('Desk lamp');
        RestrictedMenu::asAdmin(fn () => $this->menu->setGroupPrice($lamp, Shoppers::TRADE, 6.0));
        $categoryId = $this->addPanel('M1251 Trade price', $this->widget($lamp));

        $expected = $shown = [];
        foreach ($groups as $turn => $group) {
            $who = 'request ' . $turn . ', group ' . $group;
            $expected[$who] = $group === Shoppers::TRADE ? '$6.00' : '$10.00';
            $shown[$who] = $this->cardsFor($group, $categoryId)->price('Desk lamp');
        }

        self::assertSame($expected, $shown);
    }

    /** Text, pictures and links need no product card: the panel does not load it. */
    public function testABlockOfTextLoadsNoProductCard(): void
    {
        $loaded = LoadedCards::count();
        $text = $this->addPanel('M1251 Text', $this->addBlock('<p>New lamps: {{store url="lamps"}}</p>'));
        [$lamp] = $this->addProducts('Desk lamp');
        $widget = $this->addPanel('M1251 Lamp', $this->widget($lamp));

        self::assertStringContainsString('New lamps', $this->blocksFor(Shoppers::GUEST, $text)[$text]);
        self::assertSame(0, $loaded->times(), 'loaded for a block of text');

        self::assertSame(['Desk lamp'], $this->cardsFor(Shoppers::GUEST, $widget)->names(), 'a widget after a text');
        self::assertSame(1, $loaded->times(), 'control: not counted for a widget either');
    }

    /** One installation can have store views with Hyvä and with Luma. */
    public function testAStoreViewWithLumaKeepsLumasProducts(): void
    {
        ThemeOfTheStore::set(ThemeOfTheStore::LUMA);
        [$lamp] = $this->addProducts('Desk lamp');
        $categoryId = $this->addPanel('M1251 Luma', $this->widget($lamp));

        $html = $this->blocksFor(Shoppers::GUEST, $categoryId)[$categoryId];

        self::assertStringContainsString('Desk lamp', $html);
        self::assertStringContainsString('<li class="product-item', $html);
        self::assertStringContainsString('action tocart primary', $html, 'Luma\'s button is gone');
        self::assertSame([], (new HyvaCards($html))->names(), 'control: these are no cards of Hyvä');
    }

    /**
     * Products at $10.00 that everybody sees.
     *
     * @return int[]
     */
    private function addProducts(string ...$names): array
    {
        $this->menu->create(true, false);

        return RestrictedMenu::asAdmin(fn (): array => array_map(
            fn (string $name): int => $this->menu->addProduct($name, $this->menu->id(RestrictedMenu::OPEN)),
            $names
        ));
    }

    /** @return int the id of a block with Magento's "Catalog Products List" */
    private function widget(int ...$productIds): int
    {
        return $this->addBlock(ProductWidget::directive($productIds));
    }

    private function idOf(string $sku): int
    {
        return (int) $this->objectManager->get(ProductRepositoryInterface::class)->get($sku)->getId();
    }
}
