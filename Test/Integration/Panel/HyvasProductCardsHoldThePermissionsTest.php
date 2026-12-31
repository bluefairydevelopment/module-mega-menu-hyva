<?php

/**
 * Copyright © 2026 Blue Fairy Development. All rights reserved.
 */

declare(strict_types=1);

namespace BlueFairy\MegaMenuHyva\Test\Integration\Panel;

use BlueFairy\MegaMenu\Test\Integration\Helper\CategoryPermissions;
use BlueFairy\MegaMenu\Test\Integration\Helper\ProductWidget;
use BlueFairy\MegaMenu\Test\Integration\Helper\RestrictedMenu;
use BlueFairy\MegaMenu\Test\Integration\Helper\Shoppers;
use BlueFairy\MegaMenuHyva\Test\Integration\Helper\OpensPanels;
use BlueFairy\MegaMenuHyva\Test\Integration\Helper\ThemeOfTheStore;
use Magento\GraphQlCache\Controller\AbstractGraphqlCacheTest;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * M2MAP-1251: Adobe Commerce hides products and prices from customer groups. They are hidden in the product cards of a
 * Hyvä theme too, when a product widget is in the CMS block of a panel.
 *
 * With the block cache on, where Hyvä keeps its cards.
 *
 * @magentoAppArea graphql
 * @magentoDbIsolation disabled
 * @magentoAppIsolation enabled
 * @magentoCache full_page enabled
 * @magentoCache block_html enabled
 */
#[CoversNothing]
class HyvasProductCardsHoldThePermissionsTest extends AbstractGraphqlCacheTest
{
    use OpensPanels;

    protected function setUp(): void
    {
        if (!CategoryPermissions::exist()) {
            self::markTestSkipped(CategoryPermissions::NOT_HERE);
        }
        parent::setUp();
        $this->menu = new RestrictedMenu();
        $this->shoppers = new Shoppers();
        ThemeOfTheStore::set(ThemeOfTheStore::HYVA);
    }

    protected function tearDown(): void
    {
        if (!isset($this->menu)) {
            // Skipped: nothing was set up, and Magento's own tearDown() expects that it was.
            return;
        }
        try {
            $this->deleteWhatIsCommitted();
        } finally {
            parent::tearDown();
        }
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
     * @param int[] $groups
     */
    #[DataProvider('orders')]
    public function testAHiddenProductHasACardForItsGroupOnly(array $groups): void
    {
        $categoryId = $this->panelWithAWidget(true);

        foreach ($groups as $group) {
            self::assertEqualsCanonicalizing(
                $group === Shoppers::TRADE
                    ? ['Trade lamp', 'Open lamp', 'Secret price lamp']
                    : ['Open lamp', 'Secret price lamp'],
                $this->cardsFor($group, $categoryId)->names(),
                'group ' . $group
            );
        }
    }

    /** Only what somebody allowed is shown. */
    public function testOnlyAllowedProductsHaveACardWhereAllAreHiddenByDefault(): void
    {
        $categoryId = $this->panelWithAWidget(false);

        self::assertSame(['Open lamp'], $this->cardsFor(Shoppers::GUEST, $categoryId)->names());
        self::assertEqualsCanonicalizing(
            ['Trade lamp', 'Open lamp'],
            $this->cardsFor(Shoppers::TRADE, $categoryId)->names()
        );
    }

    /**
     * @param int[] $groups
     */
    #[DataProvider('orders')]
    public function testAHiddenPriceIsOnTheCardForItsGroupOnly(array $groups): void
    {
        $categoryId = $this->panelWithAWidget(true);

        foreach ($groups as $group) {
            $cards = $this->cardsFor($group, $categoryId);
            self::assertSame('$10.00', $cards->price('Open lamp'), 'control: a price for all, group ' . $group);
            self::assertSame(
                $group === Shoppers::TRADE ? '$10.00' : 'no price',
                $cards->price('Secret price lamp'),
                'group ' . $group
            );
            if ($group !== Shoppers::TRADE) {
                $markup = $cards->markup('Secret price lamp');
                self::assertFalse(str_contains($markup, 'data-price-amount'), 'an attribute has it, group ' . $group);
            }
            $cards->assertNothingDead();
        }
    }

    /**
     * Everybody sees the price of this product, but it is not the same for everybody.
     *
     * @param int[] $groups
     */
    #[DataProvider('orders')]
    public function testAGroupPriceIsOnTheCardForItsGroupOnly(array $groups): void
    {
        $categoryId = $this->panelWithAWidget(true, 6.0);

        $expected = $shown = [];
        foreach ($groups as $turn => $group) {
            $who = 'request ' . $turn . ', group ' . $group;
            $expected[$who] = $group === Shoppers::TRADE ? '$6.00' : '$10.00';
            $shown[$who] = $this->cardsFor($group, $categoryId)->price('Open lamp');
        }

        self::assertSame($expected, $shown);
    }

    /**
     * A category whose panel has a widget with all three products.
     */
    private function panelWithAWidget(bool $allowedByDefault, ?float $tradePrice = null): int
    {
        $this->menu->create($allowedByDefault);
        $lamps = $this->addLamps();
        if ($tradePrice !== null) {
            RestrictedMenu::asAdmin(fn () => $this->menu->setGroupPrice($lamps[1], Shoppers::TRADE, $tradePrice));
        }
        $categoryId = $this->addPanel('M1251 Block of lamps', $this->addBlock(ProductWidget::directive($lamps)));
        RestrictedMenu::asAdmin(static fn () => CategoryPermissions::set(
            $categoryId,
            [CategoryPermissions::EVERY_GROUP => CategoryPermissions::ALLOW]
        ));

        return $categoryId;
    }
}
