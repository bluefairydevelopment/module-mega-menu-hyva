<?php

/**
 * Copyright © 2026 Blue Fairy Development. All rights reserved.
 */

declare(strict_types=1);

namespace BlueFairy\MegaMenuHyva\Test\Unit\Package;

use Composer\Semver\Semver;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;

/**
 * composer.json admits the Magento releases and PHP lines this package has been run on, and the README names
 * the same ones. To support another one, run the package on it first, then change all three together.
 *
 * What has been run on Magento Open Source:
 * - 2.4.8-p5 on PHP 8.4 and 2.4.9 on PHP 8.5: unit tests, coding standard and static analysis;
 * - both releases on PHP 8.3: the unit tests only.
 * The store tests ran on both releases of Magento Open Source and of Adobe Commerce, the browser tests on Magento
 * Open Source 2.4.9 only. composer.json cannot tell the two editions apart, as both have the same
 * magento/framework, so the README has to say it.
 *
 * Read with Composer's own parser, so a constraint means here what it means to `composer require`.
 */
#[CoversNothing]
class TheManifestAdmitsOnlyTheMeasuredMagentoReleasesTest extends TestCase
{
    /** Magento release the package was run on => its magento/framework version. */
    private const MEASURED = ['2.4.8-p5' => '103.0.8-p5', '2.4.9' => '103.0.9'];

    /** Magento releases it was never run on, and must refuse. */
    private const NEVER_RUN = [
        '2.4.6' => '103.0.6',
        '2.4.7-p5' => '103.0.7-p5',
        'a 103.1 framework (none released)' => '103.1.0',
        'the next major version' => '104.0.0',
    ];

    /** Never run and still admitted, so that a store can update Magento: the README has to name it. */
    private const ADMITTED_NOT_RUN = ['2.4.10' => '103.0.10'];

    /** The PHP versions it was run on. */
    private const PHP_MEASURED = ['8.3.35', '8.4.26', '8.5.11'];

    /** The last version before the measured PHP lines, and the first ones after them. */
    private const PHP_NEVER_RUN = ['8.2.99', '8.6.0', '9.0.0'];

    /** The last Hyvä theme modules before 1.4.0, which has the dialog of the phone menu, and some from there on. */
    private const HYVA_WITHOUT_THE_DIALOG = ['1.3.11', '1.3.14', '1.3.99'];

    private const HYVA_WITH_THE_DIALOG = ['1.4.0', '1.5.4'];

    private static function constraint(string $package): string
    {
        $manifest = json_decode(
            (string) file_get_contents(dirname(__DIR__, 3) . '/composer.json'),
            true,
            512,
            JSON_THROW_ON_ERROR
        );
        self::assertIsString($manifest['require'][$package] ?? null, 'composer.json does not require ' . $package);

        return $manifest['require'][$package];
    }

    /**
     * Those of the versions that composer.json admits for a package.
     *
     * @param array<int|string, string> $versions
     * @return array<int|string, string>
     */
    private static function admitted(array $versions, string $package): array
    {
        $constraint = self::constraint($package);

        return array_filter($versions, static fn (string $version): bool => Semver::satisfies($version, $constraint));
    }

    public function testEveryMeasuredMagentoReleaseIsAdmitted(): void
    {
        self::assertSame(self::MEASURED, self::admitted(self::MEASURED, 'magento/framework'));
    }

    public function testNoMagentoReleaseThatWasNeverRunIsAdmitted(): void
    {
        self::assertSame(
            [],
            self::admitted(self::NEVER_RUN, 'magento/framework'),
            'composer.json admits a Magento release this package was never run on'
        );
    }

    public function testEveryMeasuredPhpLineIsAdmitted(): void
    {
        self::assertSame(self::PHP_MEASURED, self::admitted(self::PHP_MEASURED, 'php'));
    }

    public function testNoPhpLineThatWasNeverRunIsAdmitted(): void
    {
        self::assertSame(
            [],
            self::admitted(self::PHP_NEVER_RUN, 'php'),
            'composer.json admits a PHP line this package was never run on'
        );
    }

    public function testOnlyAHyvaThemeModuleWithTheDialogOfThePhoneMenuIsAdmitted(): void
    {
        $root = dirname(__DIR__, 3);
        self::assertStringContainsString(
            'x-htmldialog=',
            (string) file_get_contents($root . '/view/frontend/templates/html/header/menu/mobile.phtml'),
            'the phone menu no longer uses the dialog of 1.4.0'
        );
        $package = 'hyva-themes/magento2-theme-module';
        self::assertSame([], self::admitted(self::HYVA_WITHOUT_THE_DIALOG, $package));
        self::assertSame(self::HYVA_WITH_THE_DIALOG, self::admitted(self::HYVA_WITH_THE_DIALOG, $package));
        self::assertStringContainsString(
            '`' . $package . '` 1.4.0 or later',
            (string) file_get_contents($root . '/README.md')
        );
        self::assertStringContainsString(
            'theme module 1.4.0 or later',
            (string) file_get_contents($root . '/docs/MARKETING.txt')
        );
    }

    public function testTheReadmeNamesTheSameReleases(): void
    {
        self::assertSame(
            1,
            preg_match(
                '/^## Requirements\s*$(.*?)(?=^#{1,3} |\z)/ms',
                (string) file_get_contents(dirname(__DIR__, 3) . '/README.md'),
                $section
            ),
            'the README has no Requirements section'
        );
        self::assertStringContainsString(
            '- Magento 2.4.8 or 2.4.9 (`magento/framework ' . self::constraint('magento/framework') . '`)',
            $section[1]
        );
        self::assertStringContainsString('on Adobe Commerce 2.4.8 and 2.4.9 (integration suite)', $section[1]);
        self::assertStringContainsString('browser suite ran on Magento Open Source 2.4.9 only', $section[1]);
        self::assertStringContainsString('- PHP 8.3, 8.4 or 8.5 ', $section[1]);
        self::assertSame(self::ADMITTED_NOT_RUN, self::admitted(self::ADMITTED_NOT_RUN, 'magento/framework'));
        foreach (array_keys(self::ADMITTED_NOT_RUN) as $release) {
            self::assertStringContainsString($release . ' onwards', $section[1]);
        }
    }
}
