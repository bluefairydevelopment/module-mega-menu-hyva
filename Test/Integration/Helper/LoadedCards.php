<?php

/**
 * Copyright © 2026 Blue Fairy Development. All rights reserved.
 */

declare(strict_types=1);

namespace BlueFairy\MegaMenuHyva\Test\Integration\Helper;

use Magento\Framework\Event\Config\Data as EventConfig;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Framework\View\Element\AbstractBlock;
use Magento\TestFramework\Helper\Bootstrap;

/**
 * M2MAP-1251: how often Hyvä's product card was loaded into a layout, whichever layout that is. A test that looks into
 * the layout it gets itself found no card there after a request that had shown one.
 */
class LoadedCards implements ObserverInterface
{
    private const EVENT = 'core_layout_block_create_after';

    private int $times = 0;

    /** Count from now on. Magento sends the event for each block that it makes from layout files. */
    public static function count(): self
    {
        $om = Bootstrap::getObjectManager();
        $om->get(EventConfig::class)->merge([
            self::EVENT => ['m1251_loaded_cards' => ['instance' => self::class, 'name' => 'm1251_loaded_cards']],
        ]);

        return $om->get(self::class);
    }

    public function execute(Observer $observer): void
    {
        $block = $observer->getData('block');
        if ($block instanceof AbstractBlock && $block->getNameInLayout() === 'product_list_item') {
            $this->times++;
        }
    }

    public function times(): int
    {
        return $this->times;
    }
}
