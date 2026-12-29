<?php

/**
 * Copyright © 2026 Blue Fairy Development. All rights reserved.
 */

declare(strict_types=1);

namespace BlueFairy\MegaMenuHyva\ViewModel;

use BlueFairy\MegaMenu\Model\Config;
use Magento\Framework\View\Element\Block\ArgumentInterface;

/**
 * What the menu templates ask before they build anything. It has no cache tags, so asking adds none to the page.
 */
class MenuSettings implements ArgumentInterface
{
    /**
     * @param Config $config
     */
    public function __construct(
        private readonly Config $config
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
}
