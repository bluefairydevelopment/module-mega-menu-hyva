<?php

/**
 * Copyright © 2026 Blue Fairy Development. All rights reserved.
 */

declare(strict_types=1);

namespace BlueFairy\MegaMenuHyva\Test\Integration\Cost;

use BlueFairy\MegaMenu\Test\Integration\Helper\ProductWidget;
use BlueFairy\MegaMenu\Test\Integration\Helper\ReadCounter;
use BlueFairy\MegaMenu\Test\Integration\Helper\RestrictedMenu;
use BlueFairy\MegaMenu\Test\Integration\Helper\Shoppers;
use BlueFairy\MegaMenuHyva\Test\Integration\Helper\HyvaCards;
use BlueFairy\MegaMenuHyva\Test\Integration\Helper\OpensPanels;
use BlueFairy\MegaMenuHyva\Test\Integration\Helper\ThemeOfTheStore;
use Magento\GraphQlCache\Controller\AbstractGraphqlCacheTest;
use PHPUnit\Framework\Attributes\CoversNothing;

/**
 * M2MAP-1251: what more products in a panel's widget cost. Such a panel is built for each request, so nothing that can
 * be read for the whole list may be read product by product.
 *
 * @magentoAppArea graphql
 * @magentoDbIsolation disabled
 * @magentoAppIsolation enabled
 * @magentoCache full_page disabled
 * @magentoCache block_html enabled
 */
#[CoversNothing]
class AProductInAPanelCostsLittleTest extends AbstractGraphqlCacheTest
{
    use OpensPanels;

    /** The ratings, which no panel shows, and the prices that Magento can read for a whole list. */
    private const TABLES = [
        'review_entity_summary' => [0, 0],
        'catalog_product_entity_tier_price' => [1, 1],
        'catalogrule_product_price' => [1, 1],
    ];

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

    public function testSixProductsAskForPricesAndRatingsNoMoreOftenThanTwo(): void
    {
        $panels = $this->panelsOf(2, 4, 6);
        // What Magento reads once in a process is read here, and 2.4.9 reads one thing more in the second round.
        foreach (['first', 'second'] as $round) {
            foreach ($panels as $products => $categoryId) {
                self::assertCount($products, $this->cardsFor(Shoppers::GUEST, $categoryId)->names(), $round . ' round');
            }
        }

        $queries = $asked = [];
        foreach ($panels as $products => $categoryId) {
            $names = [];
            $counts = ReadCounter::during(function () use ($categoryId, &$names): void {
                $names = $this->cardsFor(Shoppers::GUEST, $categoryId)->names();
            });
            ReadCounter::report('panel with a widget of ' . $products . ' products on Hyva', $counts);
            self::assertCount($products, $names);
            $queries[$products] = $counts['queries'];
            foreach (array_keys(self::TABLES) as $table) {
                $asked[$table][$products] = count(
                    preg_grep('/\b(?:FROM|JOIN)\s+`\w*' . $table . '`/i', ReadCounter::$sql) ?: []
                );
            }
        }

        foreach (self::TABLES as $table => [$two, $six]) {
            self::assertSame([2 => $two, 4 => $six, 6 => $six], $asked[$table], 'queries of ' . $table);
        }
        self::assertSame(
            $queries[4] - $queries[2],
            $queries[6] - $queries[4],
            'two products more must always cost the same: ' . json_encode($queries)
        );
    }

    /**
     * @return array<int, int> the number of products => the category whose panel has a widget with them
     */
    private function panelsOf(int ...$numbers): array
    {
        $this->menu->create(true, false);
        $ids = RestrictedMenu::asAdmin(fn (): array => array_map(
            fn (int $number): int => $this->menu->addProduct('Lamp ' . $number, $this->menu->id(RestrictedMenu::OPEN)),
            range(1, max($numbers))
        ));
        $panels = [];
        foreach ($numbers as $number) {
            $widget = $this->addBlock(ProductWidget::directive(array_slice($ids, 0, $number)));
            $panels[$number] = $this->addPanel('M1251 Lamps ' . $number, $widget);
        }

        return $panels;
    }
}
