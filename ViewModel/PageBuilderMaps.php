<?php

/**
 * Copyright © 2026 Blue Fairy Development. All rights reserved.
 */

declare(strict_types=1);

namespace BlueFairy\MegaMenuHyva\ViewModel;

use Hyva\Theme\ViewModel\GoogleMapsApi;
use Magento\Framework\Module\Manager;
use Magento\Framework\View\Element\Block\ArgumentInterface;

/**
 * The store's settings for the maps of Page Builder, for a map in a panel. Page Builder is optional.
 */
class PageBuilderMaps implements ArgumentInterface
{
    private const PAGE_BUILDER = 'Magento_PageBuilder';

    /**
     * @param Manager $modules
     * @param GoogleMapsApi $googleMaps
     */
    public function __construct(
        private readonly Manager $modules,
        private readonly GoogleMapsApi $googleMaps
    ) {
    }

    /**
     * The address of Google's library with the store's key, or nothing without a key.
     *
     * @return string
     */
    public function libraryUrl(): string
    {
        return $this->hasPageBuilder() && trim((string) $this->googleMaps->getApiKey()) !== ''
            ? $this->googleMaps->getLibraryUrl()
            : '';
    }

    /**
     * The style of the maps, as JSON.
     *
     * @return string
     */
    public function style(): string
    {
        return $this->hasPageBuilder() ? (string) $this->googleMaps->getStyle() : '';
    }

    /**
     * Whether Page Builder is there. Hyvä's class for its settings fails without it.
     */
    private function hasPageBuilder(): bool
    {
        return $this->modules->isEnabled(self::PAGE_BUILDER);
    }
}
