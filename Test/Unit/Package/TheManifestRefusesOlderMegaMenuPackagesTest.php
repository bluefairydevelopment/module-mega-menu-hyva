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
 * The menu asks for its panels with GET, so the page cache keeps the answers. Only from release 2.2 on do the
 * core and the GraphQL companion mark those answers with everything they show and keep a customer's prices out
 * of the cache. composer.json therefore refuses the releases before it.
 *
 * What is checked: the version numbers in composer.json and in the README, against the releases written here.
 * The code of the other two packages is not read, and no network or git tag is needed.
 *
 * Read with Composer's own parser, so a constraint means here what it means to `composer require`.
 */
#[CoversNothing]
class TheManifestRefusesOlderMegaMenuPackagesTest extends TestCase
{
    private const CORE = 'bluefairy/module-mega-menu';

    private const GRAPHQL = 'bluefairy/module-mega-menu-graph-ql';

    /** Releases of the core and the GraphQL companion, which share their version numbers. */
    private const TOO_OLD = ['2.0.0', '2.1.0', '2.1.8'];

    private const FITTING = ['2.2.0', '2.2.1', '2.3.0'];

    /**
     * A section of composer.json: package => constraint.
     *
     * @return array<string, string>
     */
    private static function section(string $name): array
    {
        $manifest = json_decode(
            (string) file_get_contents(dirname(__DIR__, 3) . '/composer.json'),
            true,
            512,
            JSON_THROW_ON_ERROR
        );
        self::assertIsArray($manifest[$name] ?? null, 'composer.json has no ' . $name);

        return $manifest[$name];
    }

    private static function constraint(string $section, string $package): string
    {
        $constraints = self::section($section);
        self::assertArrayHasKey($package, $constraints, 'composer.json, ' . $section);

        return $constraints[$package];
    }

    public function testTheCoreHasToBeOfThisReleaseOrLater(): void
    {
        $constraint = self::constraint('require', self::CORE);

        self::assertSame([], Semver::satisfiedBy(self::TOO_OLD, $constraint));
        self::assertSame(self::FITTING, Semver::satisfiedBy(self::FITTING, $constraint));
        self::assertFalse(Semver::satisfies('3.0.0', $constraint), 'the next major core is admitted');
    }

    public function testAnOlderGraphQlCompanionIsRefusedAndNoneIsNeeded(): void
    {
        $constraint = self::constraint('conflict', self::GRAPHQL);

        self::assertSame(self::TOO_OLD, Semver::satisfiedBy(self::TOO_OLD, $constraint));
        self::assertSame([], Semver::satisfiedBy(self::FITTING, $constraint));
        self::assertArrayNotHasKey(
            self::GRAPHQL,
            self::section('require'),
            'the README says that the GraphQL companion is recommended, not required'
        );
    }

    public function testTheReadmeNamesTheSameMinimums(): void
    {
        $readme = (string) file_get_contents(dirname(__DIR__, 3) . '/README.md');
        $core = ltrim(self::constraint('require', self::CORE), '^');
        $graphQl = ltrim(self::constraint('conflict', self::GRAPHQL), '<');

        self::assertStringContainsString("- BlueFairy_MegaMenu $core or later (required", $readme);
        self::assertMatchesRegularExpression(
            '/^- BlueFairy_MegaMenuGraphQl \(recommended.*it has to be ' . preg_quote($graphQl, '/') . ' or later$/m',
            $readme
        );
    }
}
