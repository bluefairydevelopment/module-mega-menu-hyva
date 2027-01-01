<?php

/**
 * Copyright © 2026 Blue Fairy Development. All rights reserved.
 */

declare(strict_types=1);

namespace BlueFairy\MegaMenuHyva\Test\Unit\ViewModel;

use BlueFairy\MegaMenuHyva\ViewModel\PageBuilderMaps;
use Hyva\Theme\ViewModel\GoogleMapsApi;
use Magento\Framework\Module\Manager;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * M2MAP-1343
 */
#[CoversClass(PageBuilderMaps::class)]
class PageBuilderMapsTest extends TestCase
{
    private const LIBRARY = 'https://maps.example/js?key=abc';

    /**
     * The key for Google Maps and the style of the store, and what the menu gets.
     *
     * @return array<string, array{?string, ?string, string, string}>
     */
    public static function settings(): array
    {
        return [
            'a key and a style' => ['abc', '[{"featureType":"water"}]', self::LIBRARY, '[{"featureType":"water"}]'],
            'a key' => ['abc', null, self::LIBRARY, ''],
            'no key' => [null, '[]', '', '[]'],
            'an empty key' => [' ', null, '', ''],
        ];
    }

    /**
     * @dataProvider settings
     * @param string|null $key
     * @param string|null $style
     * @param string $library
     * @param string $expectedStyle
     */
    #[DataProvider('settings')]
    public function testTheMenuGetsTheSettingsOfPageBuilder(
        ?string $key,
        ?string $style,
        string $library,
        string $expectedStyle
    ): void {
        $modules = $this->createStub(Manager::class);
        $modules->method('isEnabled')->willReturnCallback(
            static fn (string $module): bool => $module === 'Magento_PageBuilder'
        );
        $google = $this->createStub(GoogleMapsApi::class);
        $google->method('getApiKey')->willReturn($key);
        $google->method('getStyle')->willReturn($style);
        $google->method('getLibraryUrl')->willReturn(self::LIBRARY);
        $maps = new PageBuilderMaps($modules, $google);

        self::assertSame($library, $maps->libraryUrl());
        self::assertSame($expectedStyle, $maps->style());
    }

    /** Hyvä's class fails in a store that has taken Page Builder out. */
    public function testWithoutPageBuilderNothingIsAsked(): void
    {
        $google = $this->createMock(GoogleMapsApi::class);
        $google->expects(self::never())->method(self::anything());
        $modules = $this->createStub(Manager::class);
        // Magento's method declares no return type, so a stub without an answer gives null, which a shop never does.
        $modules->method('isEnabled')->willReturn(false);
        $maps = new PageBuilderMaps($modules, $google);

        self::assertSame('', $maps->libraryUrl());
        self::assertSame('', $maps->style());
    }
}
