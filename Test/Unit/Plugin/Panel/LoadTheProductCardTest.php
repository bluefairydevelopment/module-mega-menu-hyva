<?php

/**
 * Copyright © 2026 Blue Fairy Development. All rights reserved.
 */

declare(strict_types=1);

namespace BlueFairy\MegaMenuHyva\Test\Unit\Plugin\Panel;

use BlueFairy\MegaMenu\Model\Log\FailureCodes;
use BlueFairy\MegaMenu\Model\Panel\BlockContent;
use BlueFairy\MegaMenu\Model\Panel\CmsBlockRendering;
use BlueFairy\MegaMenuHyva\Model\Panel\BuiltLayout;
use BlueFairy\MegaMenuHyva\Plugin\Panel\LoadTheProductCard;
use Hyva\Theme\Service\CurrentTheme;
use Magento\Framework\App\CacheInterface;
use Magento\Framework\View\Element\AbstractBlock;
use Magento\Framework\View\Layout;
use Magento\Framework\View\Layout\BuilderInterface;
use Magento\Framework\View\Layout\ProcessorInterface;
use Magento\Framework\View\LayoutInterface;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

/**
 * M2MAP-1251: when Hyvä's product card is put into the layout of a GraphQL request, and how.
 */
#[CoversClass(LoadTheProductCard::class)]
#[UsesClass(BuiltLayout::class)]
class LoadTheProductCardTest extends TestCase
{
    private const WIDGET = '<p>{{widget type="A"}}</p>';

    /** @var string[] what was done with the layout, in order */
    private array $done = [];

    /** @var array<int, array{string, array<string, string>}> */
    private array $logged = [];

    /** @var array<string, int|null> what is in the cache => for how many seconds */
    private array $cached = [];

    private bool $isCacheBroken = false;

    private ?BuilderInterface $builder = null;

    /**
     * @param bool $isHyva
     * @param bool $hasCard whether the layout has the card before
     * @param bool $getsCard whether the handles bring it
     * @param \Throwable|null $failure what loading the handles throws
     * @param class-string<LayoutInterface> $class
     */
    private function plugin(
        bool $isHyva = true,
        bool $hasCard = false,
        bool $getsCard = true,
        ?\Throwable $failure = null,
        string $class = LayoutInterface::class
    ): LoadTheProductCard {
        $update = $this->createStub(ProcessorInterface::class);
        $update->method('load')->willReturnCallback(
            function (array|string $handles) use ($update, $failure): ProcessorInterface {
                $this->done[] = 'load ' . implode(' ', (array) $handles);
                if ($failure !== null) {
                    throw $failure;
                }

                return $update;
            }
        );
        $update->method('addUpdate')->willReturnCallback(
            function (string $xml) use ($update): ProcessorInterface {
                $this->done[] = 'add ' . $xml;

                return $update;
            }
        );
        $layout = $this->createStub($class);
        if ($layout instanceof Layout) {
            $layout->method('setBuilder')->willReturnCallback(
                function (BuilderInterface $builder) use ($layout): LayoutInterface {
                    $this->done[] = 'builder';
                    $this->builder = $builder;

                    return $layout;
                }
            );
        }
        $layout->method('getUpdate')->willReturn($update);
        $layout->method('generateXml')->willReturnCallback(function () use ($layout): LayoutInterface {
            $this->done[] = 'xml';

            return $layout;
        });
        $layout->method('generateElements')->willReturnCallback(
            function () use (&$hasCard, $getsCard): void {
                $this->done[] = 'elements';
                $hasCard = $getsCard;
            }
        );
        $card = $this->createStub(AbstractBlock::class);
        $layout->method('getBlock')->willReturnCallback(
            function (string $name) use (&$hasCard, $card): AbstractBlock|bool {
                self::assertSame('product_list_item', $name);

                return $hasCard ? $card : false;
            }
        );
        $theme = $this->createStub(CurrentTheme::class);
        $theme->method('isHyva')->willReturn($isHyva);
        $logger = $this->createStub(LoggerInterface::class);
        $logger->method('warning')->willReturnCallback(
            function (string|\Stringable $message, array $context = []): void {
                $this->logged[] = [(string) $message, $context];
            }
        );

        $cache = $this->createStub(CacheInterface::class);
        $cache->method('load')->willReturnCallback(
            function (string $key): string|false {
                if ($this->isCacheBroken) {
                    throw new \RuntimeException('no cache');
                }

                return array_key_exists($key, $this->cached) ? '1' : false;
            }
        );
        $cache->method('save')->willReturnCallback(
            function (string $data, string $key, array $tags = [], ?int $seconds = null): bool {
                $this->cached[$key] = $seconds;

                return true;
            }
        );

        return new LoadTheProductCard(
            $layout,
            $theme,
            new BlockContent(),
            new FailureCodes(),
            $logger,
            new BuiltLayout($layout),
            $cache
        );
    }

    private static function before(LoadTheProductCard $plugin, string $content = self::WIDGET): void
    {
        self::assertNull(
            $plugin->beforeDuring(new CmsBlockRendering(), static fn (): string => '', $content),
            'the arguments of the rendering must stay as they are'
        );
    }

    public function testABlockWithAWidgetGetsTheCard(): void
    {
        self::before($this->plugin());

        self::assertSame([
            'load catalog_list_item hyva_catalog_list_item',
            'add <body><container name="before.body.end" label="Before Body End"/></body>',
            'xml',
            'elements',
        ], $this->done);
        self::assertSame([], $this->logged);
    }

    /** Making the blocks can bring Magento's builder, which makes them again when the next block is asked for. */
    public function testMagentosLayoutIsToldThatItIsBuilt(): void
    {
        self::before($this->plugin(class: Layout::class));

        self::assertSame(['xml', 'elements', 'builder'], array_slice($this->done, -3));
        self::assertInstanceOf(Layout::class, $this->builder?->build());
        self::assertSame('builder', end($this->done), 'the builder makes blocks');
    }

    public function testItIsLoadedOnceForAllPanelsOfARequest(): void
    {
        $plugin = $this->plugin();
        self::before($plugin);
        $first = $this->done;
        self::before($plugin);

        self::assertCount(4, $first, 'control');
        self::assertSame($first, $this->done);
    }

    /** Without the content nobody can tell, and a core before this change does not pass it. */
    public function testABlockOfTextLoadsNothing(): void
    {
        $plugin = $this->plugin();
        self::before($plugin, '<p>Only text</p>');
        $plugin->beforeDuring(new CmsBlockRendering(), static fn (): string => '');
        self::assertSame([], $this->done);

        self::before($plugin);
        self::assertNotSame([], $this->done, 'control: a later block with a widget still gets it');
    }

    public function testAnotherThemeLoadsNothing(): void
    {
        self::before($this->plugin(isHyva: false));

        self::assertSame([], $this->done);
    }

    public function testACardThatIsThereIsNotLoadedAgain(): void
    {
        self::before($this->plugin(hasCard: true));

        self::assertSame([], $this->done);
    }

    public function testAFailureIsLoggedOnceAndThePanelIsRendered(): void
    {
        $plugin = $this->plugin(failure: new \RuntimeException('a secret of the shop'));
        self::before($plugin);
        self::before($plugin);

        self::assertSame(['load catalog_list_item hyva_catalog_list_item'], $this->done);
        self::assertCount(1, $this->logged);
        self::assertStringContainsString('could not load the product card', $this->logged[0][0]);
        self::assertSame(['failure' => 'RuntimeException'], $this->logged[0][1]);
    }

    public function testABrokenCacheCostsNeitherTheBlockNorTheWarning(): void
    {
        $this->isCacheBroken = true;
        self::before($this->plugin(failure: new \LogicException()));
        self::before($this->plugin(getsCard: false));

        self::assertSame(
            [['failure' => 'LogicException'], ['missing' => 'product_list_item']],
            array_column($this->logged, 1)
        );
    }

    public function testAThemeWithoutTheCardIsLoggedOnce(): void
    {
        $plugin = $this->plugin(getsCard: false);
        self::before($plugin);
        self::before($plugin);

        self::assertCount(4, $this->done);
        self::assertCount(1, $this->logged);
        self::assertSame(['missing' => 'product_list_item'], $this->logged[0][1]);
    }

    /** Everybody can ask for a panel, so the log must not grow with each request. */
    public function testTheNextRequestTriesAgainAndLogsTheSameOnceAnHour(): void
    {
        $plugin = $this->plugin(getsCard: false);
        self::before($plugin);
        $plugin->_resetState();
        self::before($plugin);

        self::assertCount(8, $this->done);
        self::assertCount(1, $this->logged);
        self::assertSame([3600], array_values($this->cached));

        $this->cached = [];
        $plugin->_resetState();
        self::before($plugin);
        self::assertCount(2, $this->logged, 'after the hour');

        $plugin = $this->plugin(failure: new \RuntimeException());
        self::before($plugin);
        self::assertCount(3, $this->logged, 'another reason');
    }
}
