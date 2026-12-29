<?php

/**
 * Copyright © 2026 Blue Fairy Development. All rights reserved.
 */

declare(strict_types=1);

namespace BlueFairy\MegaMenuHyva\Test\Unit\ViewModel;

use BlueFairy\MegaMenu\Model\Config;
use BlueFairy\MegaMenuHyva\ViewModel\MenuSettings;
use Magento\Framework\DataObject\IdentityInterface;
use Magento\Framework\Module\Manager;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(MenuSettings::class)]
class MenuSettingsTest extends TestCase
{
    public function testTheSwitchIsTheOneOfTheCoreModule(): void
    {
        foreach ([true, false] as $enabled) {
            $config = $this->createStub(Config::class);
            $config->method('isEnabled')->willReturn($enabled);
            $settings = new MenuSettings($config, $this->createStub(Manager::class));

            self::assertSame($enabled, $settings->isEnabled());
            self::assertNotInstanceOf(IdentityInterface::class, $settings, 'Hyvä would ask it for cache tags');
        }
    }

    public function testThePanelsHaveAQueryOnlyWithTheGraphQlCompanion(): void
    {
        foreach ([true, false] as $installed) {
            $modules = $this->createStub(Manager::class);
            $modules->method('isEnabled')->willReturnCallback(
                static fn (string $module): bool => $module === 'BlueFairy_MegaMenuGraphQl' ? $installed : !$installed
            );
            $settings = new MenuSettings($this->createStub(Config::class), $modules);

            self::assertSame($installed, $settings->hasPanelQuery());
        }
    }
}
