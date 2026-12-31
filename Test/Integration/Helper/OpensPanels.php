<?php

/**
 * Copyright © 2026 Blue Fairy Development. All rights reserved.
 */

declare(strict_types=1);

namespace BlueFairy\MegaMenuHyva\Test\Integration\Helper;

use BlueFairy\MegaMenu\Test\Integration\Helper\CommittedBlock;
use BlueFairy\MegaMenu\Test\Integration\Helper\RestrictedMenu;
use BlueFairy\MegaMenuGraphQl\Test\Integration\Helper\AsksAsAShopper;

/**
 * M2MAP-1251: menu items whose panel features a CMS block, and what the panel shows a shopper. For a test that extends
 * Magento's AbstractGraphqlCacheTest.
 */
trait OpensPanels
{
    use AsksAsAShopper;

    /** @var CommittedBlock[] */
    private array $blocks = [];

    /** @return int the id of a new CMS block */
    private function addBlock(string $content): int
    {
        $this->blocks[] = $block = new CommittedBlock();

        return $block->create($content);
    }

    /** @return int the id of a new category whose panel features the block */
    private function addPanel(string $name, int $blockId): int
    {
        return RestrictedMenu::asAdmin(function () use ($name, $blockId): int {
            $categoryId = $this->menu->addCategory($name);
            $this->menu->addRow($categoryId, [
                'featured_type' => 'cms_block',
                'featured_cms_block_id' => $blockId,
            ]);

            return $categoryId;
        });
    }

    /** One request for these panels, as the desktop menu asks for each. */
    private static function queryFor(int ...$categoryIds): string
    {
        $panels = '';
        foreach ($categoryIds as $categoryId) {
            $panels .= sprintf(
                ' p%1$d: megaMenuPanel(category_id: %1$d) { featured { cms_block_content } }',
                $categoryId
            );
        }

        return '{' . $panels . ' }';
    }

    /**
     * What the shopper's request brings for the CMS block of each panel.
     *
     * @return array<int, string> category id => HTML
     */
    private function blocksFor(int $group, int ...$categoryIds): array
    {
        $answer = $this->askWithToken($group, self::queryFor(...$categoryIds));
        $html = [];
        foreach ($categoryIds as $categoryId) {
            $html[$categoryId] = (string) ($answer['data']['p' . $categoryId]['featured']['cms_block_content'] ?? '');
        }

        return $html;
    }

    private function cardsFor(int $group, int $categoryId): HyvaCards
    {
        return new HyvaCards($this->blocksFor($group, $categoryId)[$categoryId]);
    }

    private function deleteWhatIsCommitted(): void
    {
        foreach ($this->blocks as $block) {
            $block->delete();
        }
        $this->blocks = [];
        $this->menu->delete();
        RestrictedMenu::asAdmin(fn () => $this->shoppers->delete());
    }
}
