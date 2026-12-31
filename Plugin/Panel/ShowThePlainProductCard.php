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
use Magento\Framework\App\CacheInterface;
use Magento\Framework\View\Element\AbstractBlock;
use Psr\Log\LoggerInterface;

/**
 * Takes what cannot work in a menu panel out of the product cards of its CMS block. All other cards stay as they are.
 */
class ShowThePlainProductCard
{
    /**
     * With these on the list, Hyvä does not build the swatches and does not read the rating of each product. Before
     * 1.4.3 it knows the second name of the first one only.
     */
    private const NOT_IN_A_PANEL = ['hide_details', 'hideDetails', 'hide_rating_summary'];

    /** Seconds for which the same product is not logged again: everybody can ask for a panel. */
    private const LOG_AGAIN_AFTER = 3600;

    /**
     * @param CmsBlockRendering $rendering
     * @param PlainProductCard $plainCard
     * @param LoggerInterface $logger
     * @param CacheInterface $cache knows what was logged in the last hour
     */
    public function __construct(
        private readonly CmsBlockRendering $rendering,
        private readonly PlainProductCard $plainCard,
        private readonly LoggerInterface $logger,
        private readonly CacheInterface $cache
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

        $card = $this->plainCard->of($this->withoutWhatIsNotShown($parentBlock, $render));
        if ($card === null && !$this->isLogged('bluefairy_megamenu_hyva_unread_card_' . $product->getId())) {
            $this->logger->warning(
                'BlueFairy MegaMenuHyva: could not read the product card of the Hyvä theme; the product is left out of '
                . 'the panel.',
                ['product_id' => $product->getId()]
            );
        }

        return $card ?? '';
    }

    /**
     * Render with the swatches and the rating switched off, and put the list back as it was, also after a failure.
     *
     * @param AbstractBlock $list
     * @param callable $render
     * @return string
     */
    private function withoutWhatIsNotShown(AbstractBlock $list, callable $render): string
    {
        $before = array_intersect_key((array) $list->getData(), array_flip(self::NOT_IN_A_PANEL));
        $list->addData(array_fill_keys(self::NOT_IN_A_PANEL, true));
        try {
            return $render();
        } finally {
            foreach (self::NOT_IN_A_PANEL as $key) {
                if (array_key_exists($key, $before)) {
                    $list->setData($key, $before[$key]);
                } else {
                    $list->unsetData($key);
                }
            }
        }
    }

    /**
     * Whether this was logged in the last hour; if not, it counts as logged from now on. A cache that fails costs
     * neither the panel nor the warning.
     *
     * @param string $key
     * @return bool
     */
    private function isLogged(string $key): bool
    {
        try {
            if ($this->cache->load($key)) {
                return true;
            }
            $this->cache->save('1', $key, [], self::LOG_AGAIN_AFTER);
        } catch (\Throwable) {
            return false;
        }

        return false;
    }
}
