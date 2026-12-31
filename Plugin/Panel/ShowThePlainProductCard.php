<?php

/**
 * Copyright © 2026 Blue Fairy Development. All rights reserved.
 */

declare(strict_types=1);

namespace BlueFairy\MegaMenuHyva\Plugin\Panel;

use BlueFairy\MegaMenu\Model\Panel\CmsBlockRendering;
use BlueFairy\MegaMenuHyva\Model\Panel\PlainProductCard;
use Hyva\Theme\ViewModel\ProductListItem;
use Magento\Catalog\Model\Product;
use Magento\Framework\View\Element\AbstractBlock;
use Psr\Log\LoggerInterface;

/**
 * Takes what cannot work in a menu panel out of the product cards of its CMS block. All other cards stay as they are.
 */
class ShowThePlainProductCard
{
    /** With this on the list, Hyvä does not build the swatches at all. Before 1.4.3 it knows the second name only. */
    private const NO_SWATCHES = ['hide_details', 'hideDetails'];

    /**
     * @param CmsBlockRendering $rendering
     * @param PlainProductCard $plainCard
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly CmsBlockRendering $rendering,
        private readonly PlainProductCard $plainCard,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * Render the card of a product.
     *
     * @param ProductListItem $subject
     * @param callable $proceed
     * @param AbstractBlock $itemRendererBlock
     * @param Product $product
     * @param AbstractBlock $parentBlock
     * @param string $viewMode
     * @param string $templateType
     * @param string $imageDisplayArea
     * @param bool $showDescription
     * @return string
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function aroundGetItemHtmlWithRenderer(
        ProductListItem $subject,
        callable $proceed,
        AbstractBlock $itemRendererBlock,
        Product $product,
        AbstractBlock $parentBlock,
        string $viewMode,
        string $templateType,
        string $imageDisplayArea,
        bool $showDescription
    ): string {
        $render = static fn (): string => (string) $proceed(
            $itemRendererBlock,
            $product,
            $parentBlock,
            $viewMode,
            $templateType,
            $imageDisplayArea,
            $showDescription
        );
        if (!$this->rendering->isRunning()) {
            return $render();
        }

        $card = $this->plainCard->of($this->withoutSwatches($parentBlock, $render));
        if ($card === null) {
            $this->logger->warning(
                'BlueFairy MegaMenuHyva: could not read the product card of the Hyvä theme; the product is left out of '
                . 'the panel.',
                ['product_id' => $product->getId()]
            );
        }

        return $card ?? '';
    }

    /**
     * Render with the swatches switched off, and put the list back as it was, also after a failure.
     *
     * @param AbstractBlock $list
     * @param callable $render
     * @return string
     */
    private function withoutSwatches(AbstractBlock $list, callable $render): string
    {
        $before = array_intersect_key((array) $list->getData(), array_flip(self::NO_SWATCHES));
        $list->addData(array_fill_keys(self::NO_SWATCHES, true));
        try {
            return $render();
        } finally {
            foreach (self::NO_SWATCHES as $key) {
                if (array_key_exists($key, $before)) {
                    $list->setData($key, $before[$key]);
                } else {
                    $list->unsetData($key);
                }
            }
        }
    }
}
