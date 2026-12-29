<?php

/**
 * Copyright © 2026 Blue Fairy Development. All rights reserved.
 */

declare(strict_types=1);

namespace BlueFairy\MegaMenuHyva\Test\Unit\Package;

use FilesystemIterator;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;
use RecursiveCallbackFilterIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

/**
 * A number from our issue tracker means nothing to whoever reads this package, and the comments in the menu
 * template's markup and script are sent to every visitor. A comment gives the reason itself.
 */
#[CoversNothing]
class NoShippedFileCarriesATicketKeyTest extends TestCase
{
    /** Tests, tools and what git ignores do not ship; CHANGELOG.md names tickets in the entries of old releases. */
    private const NOT_READ = ['Test', 'vendor', 'node_modules', 'CHANGELOG.md'];

    /** Files that must be among those read. */
    private const MUST_BE_READ = [
        'Model/HyvaNavigationSource.php',
        'etc/di.xml',
        'view/frontend/layout/hyva_default.xml',
        'view/frontend/tailwind/module.css',
        'view/frontend/templates/html/header/menu/desktop.phtml',
        'view/frontend/templates/html/header/menu/mobile.phtml',
    ];

    /**
     * Every text file of the package, relative to its root.
     *
     * @return list<string>
     */
    private static function textFiles(): array
    {
        $root = dirname(__DIR__, 3);
        $entries = new RecursiveIteratorIterator(new RecursiveCallbackFilterIterator(
            new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS),
            static fn (SplFileInfo $entry): bool => !str_starts_with($entry->getFilename(), '.')
                && !in_array($entry->getFilename(), self::NOT_READ, true)
                && $entry->getExtension() !== 'png'
        ));
        $files = [];
        foreach ($entries as $entry) {
            $files[] = substr($entry->getPathname(), strlen($root) + 1);
        }

        return $files;
    }

    /**
     * The ticket keys in a text.
     *
     * @return list<string>
     */
    private static function ticketKeys(string $text): array
    {
        preg_match_all('/\b(?:M2MAP|WPMAP|BFDSH|BFDPROD|SEC)-\d+/', $text, $matches);

        return $matches[0];
    }

    public function testNoShippedFileCarriesATicketKey(): void
    {
        $files = self::textFiles();
        self::assertSame([], array_values(array_diff(self::MUST_BE_READ, $files)), 'these files were not read');

        $found = [];
        foreach ($files as $file) {
            $keys = self::ticketKeys((string) file_get_contents(dirname(__DIR__, 3) . '/' . $file));
            if ($keys !== []) {
                $found[$file] = $keys;
            }
        }

        self::assertSame([], $found, count($files) . ' files read');
    }

    /** The search finds a key in each kind of comment, and leaves similar text alone. */
    public function testTheSearchFindsAKey(): void
    {
        self::assertSame(
            ['M2MAP-1', 'BFDPROD-22'],
            self::ticketKeys("<!-- (M2MAP-1): why -->\n// BFDPROD-22: why")
        );
        self::assertSame([], self::ticketKeys('SHA-256, UTF-8, PSR-12, min-w-40'));
    }
}
