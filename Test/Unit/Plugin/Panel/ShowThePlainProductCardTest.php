<?php

/**
 * Copyright © 2026 Blue Fairy Development. All rights reserved.
 */

declare(strict_types=1);

namespace BlueFairy\MegaMenuHyva\Test\Unit\Plugin\Panel;

use BlueFairy\MegaMenu\Model\Panel\CmsBlockRendering;
use BlueFairy\MegaMenuHyva\Model\Panel\MarkupWithoutScripts;
use BlueFairy\MegaMenuHyva\Model\Panel\PlainProductCard;
use BlueFairy\MegaMenuHyva\Plugin\Panel\ShowThePlainProductCard;
use Hyva\Theme\ViewModel\ProductListItem;
use Magento\Catalog\Model\Product;
use Magento\Framework\App\CacheInterface;
use Magento\Framework\View\Element\AbstractBlock;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

/**
 * M2MAP-1251: the cards of a panel are plain, and no other card is touched.
 */
#[CoversClass(ShowThePlainProductCard::class)]
#[UsesClass(PlainProductCard::class)]
#[UsesClass(MarkupWithoutScripts::class)]
class ShowThePlainProductCardTest extends TestCase
{
    private const CARD = '<form class="card" @click="go"><b>Lamp</b><button>Buy</button></form>';

    private CmsBlockRendering $rendering;

    private AbstractBlock $list;

    /** @var array<int, array<string, mixed>> */
    private array $logged = [];

    /** @var array<string, int|null> what is in the cache => for how many seconds */
    private array $cached = [];

    private bool $isCacheBroken = false;

    protected function setUp(): void
    {
        $this->rendering = new CmsBlockRendering();
        // A block with nothing but its data.
        $this->list = new class extends AbstractBlock {
            // phpcs:ignore Magento2.CodeAnalysis.EmptyBlock, Generic.CodeAnalysis.UselessOverridingMethod
            public function __construct()
            {
            }
        };
    }

    /** What the plugin makes of the card that the callable renders. */
    private function show(callable $proceed, int $productId = 7): string
    {
        $logger = $this->createStub(LoggerInterface::class);
        $logger->method('warning')->willReturnCallback(
            function (string|\Stringable $message, array $context = []): void {
                $this->logged[] = $context;
            }
        );
        $product = $this->createStub(Product::class);
        $product->method('getId')->willReturn($productId);
        $cache = $this->createStub(CacheInterface::class);
        $cache->method('load')->willReturnCallback(function (string $key): string|false {
            if ($this->isCacheBroken) {
                throw new \RuntimeException('no cache');
            }

            return array_key_exists($key, $this->cached) ? '1' : false;
        });
        $cache->method('save')->willReturnCallback(
            function (string $data, string $key, array $tags = [], ?int $seconds = null): bool {
                $this->cached[$key] = $seconds;

                return true;
            }
        );

        return (new ShowThePlainProductCard(
            $this->rendering,
            new PlainProductCard(new MarkupWithoutScripts()),
            $logger,
            $cache
        ))->aroundGetItemHtmlWithRenderer(
            $this->createStub(ProductListItem::class),
            $proceed,
            $this->createStub(AbstractBlock::class),
            $product,
            $this->list,
            'grid',
            'short',
            'category_page_grid',
            false
        );
    }

    public function testACardOutsideAPanelStaysAsItIs(): void
    {
        $seen = [];
        $html = $this->show(function (...$arguments) use (&$seen): string {
            $seen = [array_slice($arguments, 3), $this->list->getData()];

            return self::CARD;
        });

        self::assertSame(self::CARD, $html);
        self::assertSame([['grid', 'short', 'category_page_grid', false], []], $seen);
    }

    public function testACardInAPanelIsPlain(): void
    {
        $arguments = [];
        $proceed = function (...$given) use (&$arguments): string {
            $arguments = array_slice($given, 3);

            return self::CARD;
        };
        $html = $this->rendering->during(fn (): string => $this->show($proceed));

        self::assertSame('<div class="card"><b>Lamp</b></div>', $html);
        self::assertSame(['grid', 'short', 'category_page_grid', false], $arguments);
        self::assertSame([], $this->logged);
    }

    /**
     * @return array<string, array{array<string, mixed>}>
     */
    public static function lists(): array
    {
        return [
            'nothing set' => [['title' => 'Lamps']],
            'set to no' => [['title' => 'Lamps', 'hide_details' => false, 'hideDetails' => null]],
            'one of them set' => [['title' => 'Lamps', 'hide_details' => true]],
            'the rating shown' => [['hide_rating_summary' => false, 'title' => 'Lamps']],
        ];
    }

    /**
     * @param array<string, mixed> $data
     */
    #[DataProvider('lists')]
    public function testTheListIsToldWhatToLeaveOutAndIsAsBeforeAfterwards(array $data): void
    {
        $this->list->setData($data);
        $during = [];
        $proceed = function () use (&$during): string {
            $during = [
                $this->list->getData('hide_details'),
                $this->list->getData('hideDetails'),
                $this->list->getData('hide_rating_summary'),
            ];

            return self::CARD;
        };
        $this->rendering->during(fn (): string => $this->show($proceed));

        self::assertSame([true, true, true], $during);
        // In any order, and with the same types: null is not false, and set to null is not unset.
        $after = $this->list->getData();
        ksort($data);
        ksort($after);
        self::assertSame($data, $after);
    }

    public function testTheListIsAsBeforeAfterAFailure(): void
    {
        $failure = new \RuntimeException('no card');
        $caught = null;
        try {
            $this->rendering->during(fn (): string => $this->show(static fn (): string => throw $failure));
        } catch (\RuntimeException $e) {
            $caught = $e;
        }

        self::assertSame($failure, $caught, 'the menu has to know that the block failed');
        self::assertSame([], $this->list->getData());
    }

    public function testACardThatCannotBeReadIsLeftOutAndLogged(): void
    {
        $html = $this->rendering->during(fn (): string => $this->show(static fn (): string => "<b>caf\xE9</b>"));

        self::assertSame('', $html);
        self::assertSame([['product_id' => 7]], $this->logged);
    }

    /** Everybody can ask for a panel, so the log must not grow with each request. */
    public function testTheSameProductIsLoggedOnceAnHour(): void
    {
        $show = fn (int $productId): string => $this->rendering->during(
            fn (): string => $this->show(static fn (): string => "<b>caf\xE9</b>", $productId)
        );
        $show(7);
        $show(7);
        self::assertSame([['product_id' => 7]], $this->logged);
        self::assertSame([3600], array_values($this->cached));

        $show(8);
        self::assertSame([['product_id' => 7], ['product_id' => 8]], $this->logged, 'another product');

        $this->cached = [];
        $show(7);
        self::assertCount(3, $this->logged, 'after the hour');
    }

    public function testABrokenCacheCostsNeitherTheBlockNorTheWarning(): void
    {
        $this->isCacheBroken = true;
        $html = $this->rendering->during(fn (): string => $this->show(static fn (): string => "<b>caf\xE9</b>"));

        self::assertSame('', $html);
        self::assertSame([['product_id' => 7]], $this->logged);
    }
}
