<?php

/**
 * Copyright © 2026 Blue Fairy Development. All rights reserved.
 */

declare(strict_types=1);

namespace BlueFairy\MegaMenuHyva\Test\Unit\Di;

use BlueFairy\MegaMenu\Model\Panel\CmsBlockRendering;
use BlueFairy\MegaMenuHyva\Plugin\Panel\LoadTheProductCard;
use BlueFairy\MegaMenuHyva\Plugin\Panel\ShowThePlainProductCard;
use Hyva\Theme\ViewModel\ProductList;
use Hyva\Theme\ViewModel\ProductListItem;
use Magento\Catalog\Model\Api\SearchCriteria\CollectionProcessor\FilterProcessor\ProductWebsiteFilter;
use Magento\Framework\View\Model\Layout\Merge;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;

/**
 * M2MAP-1251: etc/graphql/di.xml, the only place that lets the products of a widget show in a panel. Magento says
 * nothing about a plugin or an argument whose name fits nothing.
 */
#[CoversNothing]
class ThePanelsAreWiredForGraphQlTest extends TestCase
{
    private const PROCESSOR = 'BlueFairy\MegaMenuHyva\Model\Panel\ProductCollectionProcessor';

    private const FILTERS = 'BlueFairy\MegaMenuHyva\Model\Panel\ProductFilterProcessor';

    private const MAGENTOS_FILTERS = 'Magento\Catalog\Model\Api\SearchCriteria\CollectionProcessor'
        . '\ProductFilterProcessor';

    private static function xml(string $file): \SimpleXMLElement
    {
        $xml = simplexml_load_file(dirname(__DIR__, 3) . '/' . $file);
        self::assertInstanceOf(\SimpleXMLElement::class, $xml, $file);

        return $xml;
    }

    public function testBothPluginsAreOnMethodsThatExist(): void
    {
        $plugins = [];
        foreach (self::xml('etc/graphql/di.xml')->xpath('/config/type/plugin') ?: [] as $plugin) {
            $plugins[(string) $plugin['type']] = (string) ($plugin->xpath('..')[0]['name'] ?? '');
        }

        self::assertSame([
            LoadTheProductCard::class => CmsBlockRendering::class,
            ShowThePlainProductCard::class => ProductListItem::class,
        ], $plugins);
        self::assertTrue(method_exists(LoadTheProductCard::class, 'beforeDuring'));
        self::assertTrue(method_exists(CmsBlockRendering::class, 'during'));
        self::assertTrue(method_exists(ShowThePlainProductCard::class, 'aroundGetItemHtmlWithRenderer'));
        self::assertSame(
            ['itemRendererBlock', 'product', 'parentBlock', 'viewMode', 'templateType', 'imageDisplayArea',
                'showDescription'],
            array_map(
                static fn (\ReflectionParameter $parameter): string => $parameter->getName(),
                (new \ReflectionMethod(ProductListItem::class, 'getItemHtmlWithRenderer'))->getParameters()
            ),
            'Hyvä gives its card other arguments than the plugin takes'
        );
    }

    /** What another extension puts around or after the card goes through the clean-up too. */
    public function testThePlainCardIsMadeAfterEverybodyElse(): void
    {
        $plugin = self::xml('etc/graphql/di.xml')
            ->xpath('/config/type[@name="' . ProductListItem::class . '"]/plugin') ?: [];

        self::assertCount(1, $plugin);
        // An around plugin with the lowest number is the outermost one.
        self::assertLessThanOrEqual(-1000, (int) $plugin[0]['sortOrder']);
    }

    public function testTheArgumentsAreOnesTheClassesHave(): void
    {
        $arguments = [];
        foreach (self::xml('etc/graphql/di.xml')->xpath('/config/type/arguments/argument') ?: [] as $argument) {
            $type = (string) ($argument->xpath('../..')[0]['name'] ?? '');
            $names = array_map(
                static fn (\ReflectionParameter $parameter): string => $parameter->getName(),
                (new \ReflectionMethod($type, '__construct'))->getParameters()
            );
            self::assertContains((string) $argument['name'], $names, $type);
            $arguments[$type] = (string) $argument;
        }

        self::assertSame([ProductList::class, Merge::class], array_keys($arguments));
        self::assertSame(self::PROCESSOR, $arguments[ProductList::class]);
        self::assertNotSame('', $arguments[Merge::class]);
    }

    /**
     * With a filter less, Hyvä's slider has no products. Magento_Catalog has these for a page, and others for GraphQL.
     * What another module adds to them is not here: Magento's inventory export adds "inventory_stock_id" on 2.4.9.
     */
    public function testTheSliderHasTheFiltersOfMagentosCatalogModule(): void
    {
        $catalog = dirname((string) (new \ReflectionClass(ProductWebsiteFilter::class))->getFileName(), 6);
        $magentos = simplexml_load_file($catalog . '/etc/di.xml');
        self::assertInstanceOf(\SimpleXMLElement::class, $magentos);
        $expected = self::items($magentos, self::MAGENTOS_FILTERS);
        self::assertSame(ProductWebsiteFilter::class, $expected['website_id'] ?? null, 'control');

        $ours = self::xml('etc/graphql/di.xml');
        self::assertSame($expected, self::items($ours, self::FILTERS));
        $processors = self::items($ours, self::PROCESSOR);
        self::assertSame(['filters', 'sorting', 'pagination'], array_keys($processors));
        self::assertSame(self::FILTERS, $processors['filters']);
        foreach (array_merge($expected, array_diff_key($processors, ['filters' => true])) as $class) {
            self::assertTrue(class_exists($class), $class);
        }
    }

    /**
     * @return array<string, string> the items of the only argument of a virtual type
     */
    private static function items(\SimpleXMLElement $xml, string $type): array
    {
        $items = [];
        foreach ($xml->xpath('/config/virtualType[@name="' . $type . '"]/arguments/argument/item') ?: [] as $item) {
            $items[(string) $item['name']] = trim((string) $item);
        }

        return $items;
    }

    /** What the pages of a store do must not depend on any of this. */
    public function testNothingOfItIsInAnotherArea(): void
    {
        $files = glob(dirname(__DIR__, 3) . '/etc/{di.xml,*/di.xml}', GLOB_BRACE) ?: [];
        self::assertGreaterThanOrEqual(2, count($files), 'control');
        foreach ($files as $file) {
            if (!str_ends_with($file, 'etc/graphql/di.xml')) {
                self::assertStringNotContainsString('Plugin\Panel', (string) file_get_contents($file), $file);
            }
        }
    }
}
