<?php

/**
 * Copyright © 2026 Blue Fairy Development. All rights reserved.
 */

declare(strict_types=1);

namespace BlueFairy\MegaMenuHyva\Test\Unit\Model;

use BlueFairy\MegaMenu\Api\NavigationSourceInterface;
use BlueFairy\MegaMenu\Model\Config;
use BlueFairy\MegaMenuHyva\Model\HyvaNavigationSource;
use Hyva\Theme\ViewModel\Navigation as HyvaNavigation;
use PHPUnit\Framework\Attributes\CoversClass;
use BlueFairy\MegaMenu\Test\Unit\Support\DoublesFollowExpectations;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;

/**
 * M2MAP-688: on a Hyvä store the mega menu's tree is Hyvä's own, and says how deep each category stands.
 */
#[CoversClass(HyvaNavigationSource::class)]
class HyvaNavigationSourceTest extends TestCase
{
    use DoublesFollowExpectations;

    public function testItIsTheBasesTreeSource(): void
    {
        self::assertInstanceOf(
            NavigationSourceInterface::class,
            $this->source($this->createStub(HyvaNavigation::class))
        );
    }

    public function testTheTreeIsHyvasForTheSameLevel(): void
    {
        $hyva = $this->createMock(HyvaNavigation::class);
        $hyva->expects(self::once())->method('getNavigation')->with(4)->willReturn([
            'category-node-3' => ['id' => 'category-node-3', 'name' => 'Gear', 'childData' => []],
        ]);

        self::assertSame(
            ['category-node-3' => ['id' => 'category-node-3', 'name' => 'Gear', 'childData' => [], 'level' => 0]],
            $this->source($hyva)->getNavigation(4)
        );
    }

    /**
     * M2MAP-1219: Hyvä's nodes name no level, so GraphQL answered 0 for every category. The numbers are those
     * of the core module's own tree.
     */
    public function testEachCategorySaysHowDeepItStands(): void
    {
        $node = static fn (int $id, array $children): array => [
            'id' => 'category-node-' . $id,
            'childData' => $children,
        ];
        $hyva = $this->createStub(HyvaNavigation::class);
        $hyva->method('getNavigation')->willReturn([
            'category-node-3' => $node(3, ['category-node-4' => $node(4, ['category-node-5' => $node(5, [])])]),
            'category-node-6' => ['id' => 'category-node-6'],
        ]);

        $tree = $this->source($hyva)->getNavigation(4);

        $child = $tree['category-node-3']['childData']['category-node-4'];
        self::assertSame(
            ['top' => 0, 'subcategory' => 1, 'below it' => 2, 'the next top one' => 0],
            [
                'top' => $tree['category-node-3']['level'],
                'subcategory' => $child['level'],
                'below it' => $child['childData']['category-node-5']['level'],
                'the next top one' => $tree['category-node-6']['level'],
            ]
        );
    }

    public function testWithTheMegaMenuOffTheTreeIsHyvasUnchanged(): void
    {
        $child = ['id' => 'category-node-4', 'childData' => []];
        $tree = ['category-node-3' => ['id' => 'category-node-3', 'childData' => ['category-node-4' => $child]]];
        $hyva = $this->createStub(HyvaNavigation::class);
        $hyva->method('getNavigation')->willReturn($tree);

        self::assertSame($tree, $this->source($hyva, false)->getNavigation(4));
    }

    public function testHyvasFalseForNothingBecomesAnEmptyTree(): void
    {
        $hyva = $this->createStub(HyvaNavigation::class);
        $hyva->method('getNavigation')->willReturn(false);

        self::assertSame([], $this->source($hyva)->getNavigation(3));
    }

    public function testTheIdentitiesAreHyvas(): void
    {
        $hyva = $this->createMock(HyvaNavigation::class);
        $hyva->expects(self::once())->method('getIdentities')->willReturn(['cat_c_3', 'hyva_nav']);

        self::assertSame(['cat_c_3', 'hyva_nav'], $this->source($hyva)->getIdentities());
    }

    /**
     * The source over this Hyvä view model, on a store with the mega menu on or off.
     *
     * @param HyvaNavigation $hyva
     * @param bool $enabled
     * @return HyvaNavigationSource
     */
    private function source(HyvaNavigation $hyva, bool $enabled = true): HyvaNavigationSource
    {
        $config = $this->createStub(Config::class);
        $config->method('isEnabled')->willReturn($enabled);

        return new HyvaNavigationSource($hyva, $config);
    }
}
