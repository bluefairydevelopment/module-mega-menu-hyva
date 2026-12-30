<?php

/**
 * Copyright © 2026 Blue Fairy Development. All rights reserved.
 */

declare(strict_types=1);

namespace BlueFairy\MegaMenuHyva\Test\Integration\Cost;

use BlueFairy\MegaMenu\Model\CacheTag;
use BlueFairy\MegaMenu\Model\CatalogPermissions\Availability;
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
 * No code for the permissions runs in Hyvä's header today: this package has none, and Adobe Commerce filters the category
 * tree by itself. So no fault in today's code turns the two counts for the permissions red; they are here for the day
 * such code is added. All reads are compared too: the same menus are built again with our own code told that there are
 * no permissions, and may not read less. That goes red for a read by any code that asks Availability first.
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
        $without = $this->measure($where . ', our code off', false);
        foreach ($this->measure($where, true) as $what => $counts) {
            self::assertGreaterThan(0, $counts['cache'], 'control: nothing was counted for ' . $what);
            self::assertSame(0, $counts['permission_queries'], $what);
            self::assertSame(0, $counts['permission_cache'], $what);
            self::assertSame($without[$what]['queries'], $counts['queries'], $what . ': all queries');
            self::assertSame($without[$what]['cache'], $counts['cache'], $what . ': all cache reads');
        }
        self::assertGreaterThan(
            $without['rows from the cache']['queries'],
            $without['rows from the database']['queries'],
            'control: the count does not see the query for the menu rows'
        );
    }

    /**
     * @param bool $permissions false: our own code is told that there are none; Adobe Commerce's works as before
     * @return array<string, array{queries: int, cache: int, permission_queries: int, permission_cache: int}>
     */
    private function measure(string $where, bool $permissions): array
    {
        // The first menu reads what every page of the store shares.
        $this->render($permissions);
        $this->objectManager->get(CacheInterface::class)->clean([CacheTag::SENTINEL]);
        $counts = [];
        foreach (['rows from the database', 'rows from the cache'] as $what) {
            $counts[$what] = ReadCounter::during(fn () => $this->render($permissions));
            ReadCounter::report($where . ': Hyvä menus, ' . $what, $counts[$what]);
        }

        return $counts;
    }

    private function render(bool $permissions): void
    {
        NextRequest::begin();
        if (!$permissions) {
            // What the class remembers for the request; NextRequest makes it forget again.
            (new \ReflectionProperty(Availability::class, 'on'))
                ->setValue($this->objectManager->get(Availability::class), false);
        }
        $page = $this->objectManager->get(PageFactory::class)->create(false, ['isIsolated' => true]);
        $page->getConfig()->setPageLayout('1column');
        $page->addHandle(['default', 'hyva_default', 'cms_index_index']);
        $block = $page->getLayout()->getBlock('topmenu_generic');
        self::assertNotFalse($block);
        self::assertStringContainsString(RestrictedMenu::OPEN_CHILD, $block->toHtml());
    }
}
