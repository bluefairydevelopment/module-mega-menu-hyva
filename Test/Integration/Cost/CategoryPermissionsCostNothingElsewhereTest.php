<?php

/**
 * Copyright © 2026 Blue Fairy Development. All rights reserved.
 */

declare(strict_types=1);

namespace BlueFairy\MegaMenuHyva\Test\Integration\Cost;

use BlueFairy\MegaMenu\Model\CacheTag;
use BlueFairy\MegaMenu\Model\Config;
use BlueFairy\MegaMenu\Test\Integration\Helper\CategoryPermissions;
use BlueFairy\MegaMenu\Test\Integration\Helper\NextRequest;
use BlueFairy\MegaMenu\Test\Integration\Helper\ReadCounter;
use BlueFairy\MegaMenu\Test\Integration\Helper\RestrictedMenu;
use Magento\Framework\App\CacheInterface;
use Magento\Framework\App\Config\MutableScopeConfigInterface;
use Magento\Framework\View\DesignInterface;
use Magento\Framework\View\Result\PageFactory;
use Magento\Store\Model\ScopeInterface;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\TestFramework\ObjectManager;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;

/**
 * M2MAP-1246: Hyvä's header menus make no database query and no cache read for Category Permissions: not on Magento Open
 * Source, not on Adobe Commerce with them switched off, and not with them on either.
 *
 * @magentoAppArea frontend
 * @magentoDbIsolation disabled
 * @magentoAppIsolation enabled
 * @magentoCache block_html enabled
 */
#[CoversNothing]
class CategoryPermissionsCostNothingElsewhereTest extends TestCase
{
    private ObjectManager $objectManager;

    private RestrictedMenu $menu;

    protected function setUp(): void
    {
        /** @var ObjectManager $objectManager */
        $objectManager = Bootstrap::getObjectManager();
        $this->objectManager = $objectManager;
        $this->menu = new RestrictedMenu();
        $this->objectManager->get(DesignInterface::class)->setDesignTheme('Hyva/default-csp', 'frontend');
        $this->objectManager->get(MutableScopeConfigInterface::class)
            ->setValue(Config::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, 'default');
        $this->objectManager->removeSharedInstance(Config::class);
    }

    protected function tearDown(): void
    {
        $this->menu->delete();
    }

    public function testNothingIsReadForPermissionsWhereThereAreNone(): void
    {
        $this->menu->create(true, false);
        $this->assertNothingIsReadForPermissions('without permissions');
    }

    public function testNothingIsReadForPermissionsWithThem(): void
    {
        if (!CategoryPermissions::exist()) {
            self::markTestSkipped(CategoryPermissions::NOT_HERE);
        }
        $this->menu->create();
        $this->assertNothingIsReadForPermissions('with permissions');
    }

    private function assertNothingIsReadForPermissions(string $where): void
    {
        // The first menu reads what every page of the store shares.
        $this->render();
        $this->objectManager->get(CacheInterface::class)->clean([CacheTag::SENTINEL]);
        foreach (['Hyvä menus, rows from the database', 'Hyvä menus, rows from the cache'] as $what) {
            $counts = ReadCounter::during(fn () => $this->render());
            ReadCounter::report($where . ': ' . $what, $counts);
            self::assertGreaterThan(0, $counts['cache'], 'control: nothing was counted for ' . $what);
            self::assertSame(0, $counts['permission_queries'], $what);
            self::assertSame(0, $counts['permission_cache'], $what);
        }
    }

    private function render(): void
    {
        NextRequest::begin();
        $page = $this->objectManager->get(PageFactory::class)->create(false, ['isIsolated' => true]);
        $page->getConfig()->setPageLayout('1column');
        $page->addHandle(['default', 'hyva_default', 'cms_index_index']);
        $block = $page->getLayout()->getBlock('topmenu_generic');
        self::assertNotFalse($block);
        self::assertStringContainsString(RestrictedMenu::OPEN_CHILD, $block->toHtml());
    }
}
