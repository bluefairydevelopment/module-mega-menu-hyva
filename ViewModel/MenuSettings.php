<?php

/**
 * Copyright © 2026 Blue Fairy Development. All rights reserved.
 */

declare(strict_types=1);

namespace BlueFairy\MegaMenuHyva\ViewModel;

use BlueFairy\MegaMenu\Model\CatalogPermissions\Availability;
use BlueFairy\MegaMenu\Model\Config;
use Magento\Framework\Module\Manager;
use Magento\Framework\View\Element\Block\ArgumentInterface;

/**
 * What the menu templates ask before they build anything. It has no cache tags, so asking adds none to the page.
 */
class MenuSettings implements ArgumentInterface
{
    /** The package that answers the query for a panel. It is optional. */
    private const PANEL_QUERY_MODULE = 'BlueFairy_MegaMenuGraphQl';

    /**
     * @param Config $config
     * @param Manager $moduleManager
     * @param Availability $permissions
     */
    public function __construct(
        private readonly Config $config,
        private readonly Manager $moduleManager,
        private readonly Availability $permissions
    ) {
    }

    /**
     * Whether the mega menu is on for the current store view.
     *
     * @return bool
     */
    public function isEnabled(): bool
    {
        return $this->config->isEnabled();
    }

    /**
     * Whether the store can answer the query for the content of a panel.
     *
     * @return bool
     */
    public function hasPanelQuery(): bool
    {
        return $this->moduleManager->isEnabled(self::PANEL_QUERY_MODULE);
    }

    /**
     * Whether the content of a panel depends on the shopper's customer group: Adobe Commerce's Category Permissions are
     * on. They are asked first, so a store without them does nothing more for this.
     *
     * @return bool
     */
    public function hasPanelsPerCustomerGroup(): bool
    {
        return $this->permissions->areOn() && $this->hasPanelQuery();
    }
}
