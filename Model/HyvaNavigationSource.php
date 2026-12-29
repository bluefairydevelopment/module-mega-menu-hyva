<?php

/**
 * Copyright © 2026 Blue Fairy Development. All rights reserved.
 */

declare(strict_types=1);

namespace BlueFairy\MegaMenuHyva\Model;

use BlueFairy\MegaMenu\Api\NavigationSourceInterface;
use BlueFairy\MegaMenu\Model\Config;
use Hyva\Theme\ViewModel\Navigation as HyvaNavigation;

/**
 * Hyvä's navigation view model as the mega menu's tree source.
 *
 * If the base module's Navigation view model took Hyvä's view model directly, the
 * base could not compile without Hyvä. That dependency lives
 * here, behind the base's {@see NavigationSourceInterface}, and is bound by this
 * module's etc/di.xml only. The shared Hyvä instance is wrapped as-is: the tree,
 * its request-level memo and its cache identities are Hyvä's own. While the mega menu is
 * on, the level of each category is added, which Hyvä's nodes do not name.
 */
class HyvaNavigationSource implements NavigationSourceInterface
{
    /**
     * @param HyvaNavigation $navigation
     * @param Config $config
     */
    public function __construct(
        private readonly HyvaNavigation $navigation,
        private readonly Config $config
    ) {
    }

    /**
     * Hyvä's tree; Hyvä answers false for "nothing", which this contract spells [].
     *
     * With the mega menu off it is Hyvä's own, unchanged.
     *
     * @param int $maxLevel
     * @return array<int|string, array<string, mixed>>
     */
    public function getNavigation(int $maxLevel): array
    {
        $tree = $this->navigation->getNavigation($maxLevel);

        if (!is_array($tree)) {
            return [];
        }

        return $this->config->isEnabled() ? $this->withLevels($tree, 0) : $tree;
    }

    /**
     * The nodes, each with its level: 0 for the top bar, 1 for its subcategories, and so on.
     *
     * @param array<int|string, array<string, mixed>> $nodes
     * @param int $level
     * @return array<int|string, array<string, mixed>>
     */
    private function withLevels(array $nodes, int $level): array
    {
        foreach ($nodes as $key => $node) {
            $nodes[$key]['level'] = $level;
            if (is_array($node['childData'] ?? null)) {
                $nodes[$key]['childData'] = $this->withLevels($node['childData'], $level + 1);
            }
        }

        return $nodes;
    }

    /**
     * Hyvä's identities, untouched.
     *
     * @return string[]
     */
    public function getIdentities(): array
    {
        return (array) $this->navigation->getIdentities();
    }
}
