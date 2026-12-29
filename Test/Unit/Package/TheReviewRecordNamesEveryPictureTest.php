<?php

/**
 * Copyright © 2026 Blue Fairy Development. All rights reserved.
 */

declare(strict_types=1);

namespace BlueFairy\MegaMenuHyva\Test\Unit\Package;

use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;

/**
 * docs/images/REVIEWED.md has one row for each picture this package ships: the sha256 of the file somebody has
 * looked at, or "not looked at yet". A sha256 has to be the one of the file, so a picture that is replaced goes
 * back to "not looked at yet" until somebody has opened it.
 */
#[CoversNothing]
class TheReviewRecordNamesEveryPictureTest extends TestCase
{
    private const NOT_YET = 'not looked at yet';

    /**
     * The rows of a review record: file name => what its first column says.
     *
     * @return list<array{string, string}>
     */
    private static function rows(string $record): array
    {
        preg_match_all('/^\| `?([^|`]+?)`? \| `([^|`]+)` \|$/m', $record, $matches, PREG_SET_ORDER);

        return array_map(static fn (array $match): array => [$match[2], $match[1]], $matches);
    }

    public function testEveryPictureHasOneRowAndEverySha256IsTheFiles(): void
    {
        $folder = dirname(__DIR__, 3) . '/docs/images';
        self::assertFileExists($folder . '/REVIEWED.md');
        $rows = self::rows((string) file_get_contents($folder . '/REVIEWED.md'));
        $pictures = array_map('basename', glob($folder . '/*.png') ?: []);
        self::assertGreaterThanOrEqual(15, count($pictures), 'the pictures were not found');

        $named = array_column($rows, 0);
        sort($named);
        self::assertSame($pictures, $named, 'the record and the folder do not have the same pictures');
        foreach ($rows as [$file, $state]) {
            if ($state !== self::NOT_YET) {
                self::assertSame(hash_file('sha256', $folder . '/' . $file), $state, $file . ' was not looked at');
            }
        }
    }

    public function testARowOfEachKindIsRead(): void
    {
        $sha256 = str_repeat('0a', 32);
        self::assertSame(
            [['one.png', $sha256], ['two.png', self::NOT_YET]],
            self::rows("| sha256 | file |\n| :--- | :--- |\n| `$sha256` | `one.png` |\n| " . self::NOT_YET
                . " | `two.png` |\n")
        );
    }

    /** Every picture is shown by a document, and every picture a document shows is there. */
    public function testTheFeaturesGuideShowsEveryPicture(): void
    {
        $package = dirname(__DIR__, 3);
        preg_match_all(
            '~\]\(docs/images/([^)]+)\)~',
            (string) file_get_contents($package . '/FEATURES.md'),
            $shown
        );
        $names = array_values(array_unique($shown[1]));
        sort($names);

        self::assertSame(array_map('basename', glob($package . '/docs/images/*.png') ?: []), $names);
    }
}
