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
 * M2MAP-1251: the names of the blocks that are rendered, also of those whose HTML is thrown away.
 */
class RenderedBlocks implements ObserverInterface
{
    private const EVENT = 'view_block_abstract_to_html_before';

    /** @var string[] */
    private array $names = [];

    /** Listen from now on. */
    public static function listen(): self
    {
        $om = Bootstrap::getObjectManager();
        $om->get(EventConfig::class)->merge([
            self::EVENT => ['m1251_rendered_blocks' => ['instance' => self::class, 'name' => 'm1251_rendered_blocks']],
        ]);

        return $om->get(self::class);
    }

    public function execute(Observer $observer): void
    {
        $block = $observer->getData('block');
        if ($block instanceof AbstractBlock) {
            $this->names[] = (string) $block->getNameInLayout();
        }
    }

    /**
     * @return string[]
     */
    public function names(): array
    {
        return $this->names;
    }
}
