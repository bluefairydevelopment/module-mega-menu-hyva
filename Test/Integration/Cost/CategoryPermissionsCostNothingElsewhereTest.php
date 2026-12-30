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
use Magento\Framework\Module\Manager;
use Magento\Framework\View\DesignInterface;
use Magento\Framework\View\Result\PageFactory;
use Magento\Store\Model\ScopeInterface;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\TestFramework\ObjectManager;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;

/**
 * M2MAP-1246: Hyvä's header menus make no database query and no cache read for Category Permissions: not on Magento Open
 * Source, not on Adobe Commerce with them switched off, and with them on only one query, for the featured products of
 * categories without subcategories.
 *
 * Adobe Commerce filters the category tree by itself. The code for the permissions in Hyvä's header is the core
 * module's for featured products, and this package's two values that say which version of the page this is
 * (M2MAP-1254), which are worked out from the session without a read. The test with a featured product is also the
 * proof that the count sees a read for the permissions here, without which the zeros of the others would say nothing.
 * All reads are compared too, with the same menus built by our own code when it is told that there are no permissions.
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
        $this->featureAProduct();
        $this->assertReadsForPermissions('without permissions', 0);
    }

    public function testAFeaturedProductTakesOneQueryWithPermissions(): void
    {
        if (!CategoryPermissions::exist()) {
            self::markTestSkipped(CategoryPermissions::NOT_HERE);
        }
        $this->menu->create();
        $this->featureAProduct();
        $this->assertReadsForPermissions('with permissions, a featured product', 1);
    }

    public function testNothingIsReadForPermissionsWithThem(): void
    {
        if (!CategoryPermissions::exist()) {
            self::markTestSkipped(CategoryPermissions::NOT_HERE);
        }
        $this->menu->create();
        $this->assertReadsForPermissions('with permissions', 0);
    }

    /** In a category without subcategories: whether it has a panel depends on the product. */
    private function featureAProduct(): void
    {
        RestrictedMenu::asAdmin(function (): void {
            $lamps = $this->menu->addCategory('M1246 Lamps');
            $this->menu->addRow($lamps, [
                'featured_type' => 'products',
                'featured_product_ids' => json_encode([$this->menu->addProduct('Open lamp', $lamps)]),
            ]);
        });
    }

    /**
     * @param int $queries how many the header makes for the permissions
     */
    private function assertReadsForPermissions(string $where, int $queries): void
    {
        $without = $this->measure($where . ', our code off', false);
        foreach ($this->measure($where, true) as $what => $counts) {
            self::assertGreaterThan(0, $counts['cache'], 'control: nothing was counted for ' . $what);
            self::assertSame($queries, $counts['permission_queries'], $what);
            self::assertSame(0, $counts['permission_cache'], $what);
            self::assertSame($queries, $counts['queries'] - $without[$what]['queries'], $what . ': all queries');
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
        $html = $block->toHtml();
        self::assertStringContainsString(RestrictedMenu::OPEN_CHILD, $html);
        self::assertSame(
            $this->objectManager->get(Availability::class)->areOn()
                && $this->objectManager->get(Manager::class)->isEnabled('BlueFairy_MegaMenuGraphQl'),
            str_contains($html, ' data-page-version="'),
            'the version of the page is worked out where it is not needed, or the reads for it are not in the count'
        );
    }
}
