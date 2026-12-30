<?php

/**
 * Copyright © 2026 Blue Fairy Development. All rights reserved.
 */

declare(strict_types=1);

namespace BlueFairy\MegaMenuHyva\Test\Unit\ViewModel\CatalogPermissions;

use BlueFairy\MegaMenu\Model\CatalogPermissions\CustomerGroupHash;
use BlueFairy\MegaMenuHyva\ViewModel\CatalogPermissions\PageVersion;
use Magento\Customer\Model\Session as CustomerSession;
use Magento\Framework\App\Http\Context as HttpContext;
use Magento\Framework\DataObject\IdentityInterface;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * M2MAP-1254: what the page tells the menu's script about itself.
 */
#[CoversClass(PageVersion::class)]
class PageVersionTest extends TestCase
{
    private function page(?string $vary, mixed $group = 0): PageVersion
    {
        $context = $this->createStub(HttpContext::class);
        $context->method('getVaryString')->willReturn($vary);
        $session = $this->createStub(CustomerSession::class);
        $session->method('getCustomerGroupId')->willReturn($group);
        $hash = $this->createStub(CustomerGroupHash::class);
        $hash->method('of')->willReturnCallback(static fn (int $id): string => 'hash of group ' . $id);

        return new PageVersion($context, $session, $hash);
    }

    public function testTheMarkerDiffersForEveryVersionOfThePageAndForEveryStoreView(): void
    {
        $markers = [
            $this->page(null)->marker('en'),
            $this->page('vary of retail')->marker('en'),
            $this->page('vary of trade')->marker('en'),
            $this->page('vary of trade')->marker('fr'),
        ];

        self::assertCount(4, array_unique($markers));
        self::assertSame($markers[2], $this->page('vary of trade')->marker('en'), 'one version has one marker');
        self::assertMatchesRegularExpression('/^[0-9a-f]{64}\z/', $markers[0], 'a guest has a marker too');
    }

    /** It is the value of a cookie that a script may not read. */
    public function testTheMarkerIsNotTheVaryString(): void
    {
        $vary = hash('sha256', 'a vary string');

        self::assertNotSame($vary, $this->page($vary)->marker(''));
        self::assertNotSame($vary, $this->page($vary)->marker('en'));
    }

    /** The session gives the number as it was stored: from the database, a string. */
    public function testTheGroupIsTheOneOfTheSession(): void
    {
        self::assertSame('hash of group 0', $this->page(null)->customerGroup());
        self::assertSame('hash of group 2', $this->page('vary of trade', '2')->customerGroup());
    }

    public function testItGivesHyvaNoCacheTags(): void
    {
        self::assertNotInstanceOf(IdentityInterface::class, $this->page(null));
    }
}
