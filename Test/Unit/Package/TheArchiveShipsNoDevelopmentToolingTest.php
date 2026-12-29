<?php

/**
 * Copyright © 2026 Blue Fairy Development. All rights reserved.
 */

declare(strict_types=1);

namespace BlueFairy\MegaMenuHyva\Test\Unit\Package;

use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * What a store installs is the `git archive` of the release, so this reads that archive and not the
 * .gitattributes file that shapes it: a rule for a path that does not exist matches nothing and says nothing,
 * and a rule that is too wide drops files a store needs.
 *
 * The archive is built from HEAD with --worktree-attributes, so a rule that is not committed yet counts.
 */
#[CoversNothing]
class TheArchiveShipsNoDevelopmentToolingTest extends TestCase
{
    /** Pattern of a file that must never be in the archive => a path it has to match. */
    private const NEVER_SHIPPED = [
        '#(^|/)Test/#' => 'Test/Unit/Package/SomeTest.php',
        '#(^|/)\.#' => '.gitattributes',
        '#(^|/)(phpunit|phpstan|phpcs)[^/]*$#' => 'phpunit.xml.dist',
        '#(^|/)(package|package-lock)\.json$#' => 'package-lock.json',
        '#(^|/)composer\.lock$#' => 'composer.lock',
        '#(^|/)(node_modules|vendor)/#' => 'view/node_modules/tool/index.js',
        '#^(docs-build|scripts)/#' => 'docs-build/build-guides.py',
        '#(^|/)MARKETING\.txt$#' => 'docs/MARKETING.txt',
        '#(^|/)REVIEWED\.md$#' => 'docs/images/REVIEWED.md',
    ];

    /** Files of which one missing means that the wrong thing was read, or that the package is broken. */
    private const ALWAYS_SHIPPED = [
        'CHANGELOG.md',
        'FEATURES.md',
        'LICENSE.txt',
        'README.md',
        'composer.json',
        'docs/images/desktop-nav-bar-rest.png',
        'etc/di.xml',
        'etc/module.xml',
        'registration.php',
        'view/frontend/tailwind/module.css',
        'view/frontend/tailwind/tailwind.config.js',
        'view/frontend/templates/html/header/menu/desktop.phtml',
        'view/frontend/templates/html/header/menu/mobile.phtml',
    ];

    /**
     * Run a command in the package directory and return its output, or throw if it fails.
     *
     * Each GIT_* variable except GIT_EXEC_PATH is removed: inside a git hook they name the repository of the
     * hook, and git would read that one instead of this package.
     *
     * @param list<string> $command
     */
    private static function commandOutput(array $command): string
    {
        $environment = array_filter(
            getenv(),
            static fn (string $name): bool => !str_starts_with($name, 'GIT_') || $name === 'GIT_EXEC_PATH',
            ARRAY_FILTER_USE_KEY
        );
        $process = proc_open(
            $command,
            [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes,
            dirname(__DIR__, 3),
            $environment
        );
        if (!is_resource($process)) {
            throw new RuntimeException('cannot start ' . $command[0]);
        }
        $output = (string) stream_get_contents($pipes[1]);
        $errors = (string) stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $status = proc_close($process);
        if ($status !== 0) {
            throw new RuntimeException(implode(' ', $command) . ' exited ' . $status . ': ' . $errors);
        }

        return $output;
    }

    /**
     * Every file in the archive, without the directories.
     *
     * @return list<string>
     */
    private static function archivedFiles(): array
    {
        $archive = (string) tempnam(sys_get_temp_dir(), 'mega-menu-hyva-archive');
        try {
            self::commandOutput(['git', 'archive', '--format=tar', '--worktree-attributes', '-o', $archive, 'HEAD']);
            $entries = explode("\n", self::commandOutput(['tar', '-tf', $archive]));
        } finally {
            unlink($archive);
        }

        return array_values(array_filter(
            $entries,
            static fn (string $entry): bool => $entry !== '' && !str_ends_with($entry, '/')
        ));
    }

    /**
     * Those of the files that must never ship.
     *
     * @param list<string> $files
     * @return list<string>
     */
    private static function neverShipped(array $files): array
    {
        return array_values(array_filter($files, static function (string $file): bool {
            foreach (array_keys(self::NEVER_SHIPPED) as $pattern) {
                if (preg_match($pattern, $file) === 1) {
                    return true;
                }
            }

            return false;
        }));
    }

    public function testNoFileOfOursIsInTheArchive(): void
    {
        $files = self::archivedFiles();

        self::assertSame([], array_values(array_diff(self::ALWAYS_SHIPPED, $files)), 'the archive misses these files');
        self::assertSame(
            [],
            self::neverShipped($files),
            'the archive (' . count($files) . ' files) holds files that are no use to a store: '
            . 'add them to .gitattributes as export-ignore'
        );
    }

    /** The record of who looked at the pictures is ours: it is in the repository, and no store gets it. */
    public function testTheReviewRecordOfThePicturesStaysHere(): void
    {
        $tracked = explode("\0", self::commandOutput(['git', 'ls-tree', '-r', '-z', '--name-only', 'HEAD']));

        self::assertContains('docs/images/REVIEWED.md', $tracked);
        self::assertNotContains('docs/images/REVIEWED.md', self::archivedFiles());
    }

    /** A rule that is too wide drops files without a word, so everything else in the repository has to ship. */
    public function testEveryOtherFileIsInTheArchive(): void
    {
        $tracked = array_values(array_filter(
            explode("\0", self::commandOutput(['git', 'ls-tree', '-r', '-z', '--name-only', 'HEAD']))
        ));
        $expected = array_values(array_diff($tracked, self::neverShipped($tracked)));

        self::assertSame([], array_values(array_diff(self::ALWAYS_SHIPPED, $expected)), 'the repository was not read');
        self::assertSame(
            [],
            array_values(array_diff($expected, self::archivedFiles())),
            'a rule in .gitattributes keeps these files from the store'
        );
    }

    /** Each pattern on its own finds the file it is there for, and none of them finds a file that ships. */
    public function testEveryPatternFindsItsFileAndNoFileThatShips(): void
    {
        foreach (self::NEVER_SHIPPED as $pattern => $file) {
            self::assertMatchesRegularExpression($pattern, $file);
        }
        self::assertSame(array_values(self::NEVER_SHIPPED), self::neverShipped(array_values(self::NEVER_SHIPPED)));
        self::assertSame([], self::neverShipped(self::ALWAYS_SHIPPED));
    }
}
