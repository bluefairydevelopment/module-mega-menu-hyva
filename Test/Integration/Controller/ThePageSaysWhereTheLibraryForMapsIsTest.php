<?php

/**
 * Copyright © 2026 Blue Fairy Development. All rights reserved.
 */

declare(strict_types=1);

namespace BlueFairy\MegaMenuHyva\Test\Integration\Controller;

use BlueFairy\MegaMenu\Test\Integration\Helper\StorefrontMenu;
use BlueFairy\MegaMenuHyva\Test\Integration\Helper\ThemeOfTheStore;
use Magento\Framework\App\Config\MutableScopeConfigInterface;
use Magento\Framework\View\DesignInterface;
use Magento\PageBuilder\Block\GoogleMapsApi;
use Magento\Store\Model\ScopeInterface;
use Magento\TestFramework\TestCase\AbstractController;
use Magento\Theme\Model\ResourceModel\Theme\CollectionFactory as ThemeCollectionFactory;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * M2MAP-1343: the menu can draw a map in a panel only with the store's key for Google Maps.
 *
 * @magentoAppArea frontend
 * @magentoDbIsolation enabled
 * @magentoAppIsolation enabled
 */
#[CoversNothing]
class ThePageSaysWhereTheLibraryForMapsIsTest extends AbstractController
{
    /**
     * The key of the store, and how often the page names Google's library.
     *
     * @return array<string, array{string, int}>
     */
    public static function keys(): array
    {
        return ['with a key' => ['m1343-key', 1], 'without a key' => ['', 0]];
    }

    /**
     * @dataProvider keys
     * @param string $key
     * @param int $expected
     */
    #[DataProvider('keys')]
    public function testOnlyAPageOfAStoreWithAKeyNamesTheLibrary(string $key, int $expected): void
    {
        ThemeOfTheStore::set(ThemeOfTheStore::HYVA);
        $theme = $this->_objectManager->get(ThemeCollectionFactory::class)->create()
            ->getThemeByFullPath(ThemeOfTheStore::HYVA);
        $this->_objectManager->get(DesignInterface::class)->setDesignTheme($theme, 'frontend');
        $config = $this->_objectManager->get(MutableScopeConfigInterface::class);
        foreach ([null, 'default'] as $store) {
            $scope = $store === null ? 'default' : ScopeInterface::SCOPE_STORE;
            $config->setValue(GoogleMapsApi::GOOGLE_MAPS_API_KEY_PATH, $key, $scope, $store);
        }
        StorefrontMenu::create();

        $this->dispatch('/');
        $body = (string) $this->getResponse()->getBody();

        self::assertStringContainsString('x-data="megaMenuDesktop"', $body, 'control: the mega menu is not there');
        self::assertSame($expected, substr_count($body, 'https://maps.googleapis.com/maps/api/js'));
        self::assertSame(
            $expected,
            preg_match('/\sdata-map-library="[^"]*[?&;]key=m1343-key"/', $body),
            'the menu does not have the address with the key'
        );
    }
}
