<?php

/**
 * Copyright © 2026 Blue Fairy Development. All rights reserved.
 */

declare(strict_types=1);

namespace BlueFairy\MegaMenuHyva\Plugin\Panel;

use BlueFairy\MegaMenu\Model\Log\FailureCodes;
use BlueFairy\MegaMenu\Model\Panel\BlockContent;
use BlueFairy\MegaMenu\Model\Panel\CmsBlockRendering;
use BlueFairy\MegaMenuHyva\Model\Panel\BuiltLayout;
use Hyva\Theme\Service\CurrentTheme;
use Magento\Framework\App\CacheInterface;
use Magento\Framework\ObjectManager\ResetAfterRequestInterface;
use Magento\Framework\View\Layout;
use Magento\Framework\View\LayoutInterface;
use Psr\Log\LoggerInterface;

/**
 * Puts Hyvä's product card into the layout before the CMS block of a panel is rendered.
 *
 * Every product list of a Hyvä theme, also the one in a widget, prints its products with the block "product_list_item"
 * and shows nothing without it. The theme gives it to its pages in the layout handle "catalog_list_item", but a GraphQL
 * request has no page. It has to be there before the widget is: loading a handle empties the structure of the layout,
 * in which the widget then stands.
 *
 * Only in a store view with a Hyvä theme, only for a block with a widget or another code in it, and tried once in a
 * request.
 */
class LoadTheProductCard implements ResetAfterRequestInterface
{
    private const CARD = 'product_list_item';

    /** On its pages Hyvä adds the second one by itself: a module can have a file for Hyvä themes only. */
    private const HANDLES = ['catalog_list_item', 'hyva_catalog_list_item'];

    /** The theme's handle puts scripts there. Every page has it; without it, Magento logs an error each time. */
    private const END_OF_THE_PAGE = '<body><container name="before.body.end" label="Before Body End"/></body>';

    /** Seconds for which the same reason is not logged again: everybody can ask for a panel. */
    private const LOG_AGAIN_AFTER = 3600;

    /** @var bool */
    private bool $isTried = false;

    /**
     * @param LayoutInterface $layout
     * @param CurrentTheme $currentTheme
     * @param BlockContent $blockContent
     * @param FailureCodes $failureCodes
     * @param LoggerInterface $logger
     * @param BuiltLayout $builtLayout
     * @param CacheInterface $cache knows what was logged in the last hour
     */
    public function __construct(
        private readonly LayoutInterface $layout,
        private readonly CurrentTheme $currentTheme,
        private readonly BlockContent $blockContent,
        private readonly FailureCodes $failureCodes,
        private readonly LoggerInterface $logger,
        private readonly BuiltLayout $builtLayout,
        private readonly CacheInterface $cache
    ) {
    }

    /**
     * Load the card if this block can need it.
     *
     * @param CmsBlockRendering $subject
     * @param callable $render
     * @param string $content the block's content as Magento's filter gets it
     * @return array<int, mixed>|null always null: the arguments stay as they are
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function beforeDuring(CmsBlockRendering $subject, callable $render, string $content = ''): ?array
    {
        if ($this->isTried || !$this->blockContent->canDependOnShopper($content)) {
            return null;
        }
        try {
            if ($this->currentTheme->isHyva() && !$this->layout->getBlock(self::CARD)) {
                $this->isTried = true;
                $this->load();
            }
        } catch (\Throwable $e) {
            // The panel is shown all the same, with everything of the block but its products.
            $this->warn(['failure' => $this->failureCodes->of($e)]);
        }

        return null;
    }

    /**
     * Start the next request of an application server without a try.
     *
     * @return void
     */
    public function _resetState(): void
    {
        $this->isTried = false;
    }

    /**
     * Load the handles into the layout that the widgets use.
     *
     * @return void
     */
    private function load(): void
    {
        $update = $this->layout->getUpdate();
        $update->load(self::HANDLES);
        $update->addUpdate(self::END_OF_THE_PAGE);
        $this->layout->generateXml();
        $this->layout->generateElements();
        if ($this->layout instanceof Layout) {
            // One of the blocks can bring Magento's own builder, which would make all of them a second time.
            $this->layout->setBuilder($this->builtLayout);
        }
        if (!$this->layout->getBlock(self::CARD)) {
            $this->warn(['missing' => self::CARD]);
        }
    }

    /**
     * Log why products are missing, once an hour for each reason.
     *
     * @param array<string, string> $context
     * @return void
     */
    private function warn(array $context): void
    {
        if ($this->isLogged('bluefairy_megamenu_hyva_no_card_' . sha1(implode(' ', $context)))) {
            return;
        }
        $this->logger->warning(
            'BlueFairy MegaMenuHyva: could not load the product card of the Hyvä theme; a panel whose CMS block has a '
            . 'product widget is shown without the products.',
            $context
        );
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
