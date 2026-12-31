<?php

/**
 * Copyright © 2026 Blue Fairy Development. All rights reserved.
 */

declare(strict_types=1);

namespace BlueFairy\MegaMenuHyva\Model\Panel;

use Magento\Framework\View\Layout\BuilderInterface;
use Magento\Framework\View\LayoutInterface;

/**
 * Tells a layout whose blocks are made that there is nothing left to build.
 *
 * Magento's builder makes the blocks of a layout when the first one is asked for. It does not know that they are there
 * already, and would make them all again.
 */
class BuiltLayout implements BuilderInterface
{
    /**
     * @param LayoutInterface $layout
     */
    public function __construct(private readonly LayoutInterface $layout)
    {
    }

    /**
     * The layout as it is.
     *
     * @return LayoutInterface
     */
    public function build()
    {
        return $this->layout;
    }
}
