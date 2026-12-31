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
use Magento\Catalog\Model\Api\SearchCriteria\ProductCollectionProcessor;
use Magento\Framework\Api\SearchCriteria\CollectionProcessorInterface;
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
        self::assertSame(ProductCollectionProcessor::class, $arguments[ProductList::class]);
        self::assertTrue(is_a(ProductCollectionProcessor::class, CollectionProcessorInterface::class, true));
        self::assertNotSame('', $arguments[Merge::class]);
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
