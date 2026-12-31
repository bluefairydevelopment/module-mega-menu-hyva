<?php

/**
 * Copyright © 2026 Blue Fairy Development. All rights reserved.
 */

declare(strict_types=1);

namespace BlueFairy\MegaMenuHyva\Test\Integration\Helper;

use BlueFairy\MegaMenu\Model\Config;
use Magento\Framework\App\Cache\TypeListInterface;
use Magento\Framework\App\Config\MutableScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\Theme\Model\ResourceModel\Theme\CollectionFactory;
use PHPUnit\Framework\Assert;

/**
 * M2MAP-1251: the theme the store view "default" is configured with, for a test that asks /graphql.
 */
class ThemeOfTheStore
{
    public const HYVA = 'frontend/Hyva/default-csp';

    public const LUMA = 'frontend/Magento/luma';

    /** The store view has this theme and the mega menu, and nothing is kept from before. */
    public static function set(string $path): void
    {
        $om = Bootstrap::getObjectManager();
        $theme = $om->get(CollectionFactory::class)->create()->getThemeByFullPath($path);
        Assert::assertNotEmpty($theme->getId(), $path . ' is not installed');
        $config = $om->get(MutableScopeConfigInterface::class);
        $config->setValue('design/theme/theme_id', (string) $theme->getId(), ScopeInterface::SCOPE_STORE, 'default');
        $config->setValue(Config::XML_PATH_ENABLED, '1', ScopeInterface::SCOPE_STORE, 'default');
        $om->removeSharedInstance(Config::class);
        foreach (['block_html', 'full_page', 'layout'] as $type) {
            $om->get(TypeListInterface::class)->cleanType($type);
        }
    }
}
