<?php

/**
 * Copyright © 2026 Blue Fairy Development. All rights reserved.
 */

declare(strict_types=1);

namespace BlueFairy\MegaMenuHyva\Test\Unit\Package;

use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * This companion stores nothing, but its README also names the core module, whose tables the next
 * setup:upgrade drops while it is disabled. No document may say that disabling keeps the data, and the
 * README has to warn at its disable command and give the setting that pauses the menu.
 */
#[CoversNothing]
class NoDocumentSaysDisablingKeepsTheDataTest extends TestCase
{
    /** A sentence that matches all three promises that the data survives module:disable. */
    private const PROMISE = [
        '/\bdisabl(?:e|es|ed|ing)\b|\bswitch(?:ed|ing)? off the (?:module|extension)\b/i',
        '/\b(?:keeps?|keeping|kept|remains?|retain(?:s|ed)?|preserv(?:e|es|ed)|intact|untouched|stays?'
            . '|surviv(?:e|es|ed)|safe|without (?:any )?loss|loses? nothing|nothing is (?:lost|deleted|removed)'
            . '|(?:not|never) (?:be )?(?:lost|deleted|dropped|removed)|does not (?:lose|delete|drop|remove))\b/i',
        '/\b(?:data|tables?|rows?|records?|settings?|configuration|enrichment|overrides?|items?|nothing|loss)\b/i',
    ];

    private const DOCUMENTS = ['README.md', 'FEATURES.md', 'docs/MARKETING.txt'];

    private const CORE_TABLES = ['bluefairy_megamenu_item', 'bluefairy_megamenu_child_override'];

    public function testNoDocumentSaysThatDisablingKeepsTheData(): void
    {
        $promises = [];
        foreach (self::DOCUMENTS as $document) {
            $sentences = $this->sentences($this->read($document));
            self::assertGreaterThan(5, count($sentences), $document . ' was not split into sentences');
            foreach (array_filter($sentences, $this->isPromise(...)) as $sentence) {
                $promises[] = $document . ': ' . $sentence;
            }
        }
        foreach (array_filter($this->sentences($this->unreleasedChanges()), $this->isPromise(...)) as $sentence) {
            $promises[] = 'CHANGELOG.md: ' . $sentence;
        }

        self::assertSame([], $promises);
    }

    public function testTheReadmeWarnsAtItsDisableCommandAndSaysHowToPause(): void
    {
        $section = $this->oneLine($this->section('Disable this companion'));

        self::assertStringContainsString('module:disable BlueFairy_MegaMenuHyva', $section);
        $missing = [];
        foreach ([
            'This companion stores nothing in the database',
            'Do not add `BlueFairy_MegaMenu` to this command',
            'next `setup:upgrade` that runs while the core module is disabled deletes its tables',
            'set **Enable Mega Menu** to No',
            'take a database backup first',
            'This companion then draws a plain category menu',
            ...array_map(static fn (string $table): string => '`' . $table . '`', self::CORE_TABLES),
        ] as $statement) {
            if (!str_contains($section, $statement)) {
                $missing[] = $statement;
            }
        }

        self::assertSame([], $missing);
    }

    public function testThisCompanionStoresNothing(): void
    {
        $package = dirname(__DIR__, 3);
        self::assertFileExists($package . '/etc/module.xml');
        foreach ([
            'etc/db_schema.xml',
            'etc/db_schema_whitelist.json',
            'etc/config.xml',
            'etc/adminhtml/system.xml',
        ] as $file) {
            self::assertFileDoesNotExist($package . '/' . $file, 'the README says that this companion stores nothing');
        }
        self::assertDirectoryDoesNotExist($package . '/Setup', 'the README says that this companion stores nothing');
    }

    /** Magento refuses to uninstall the core module while a companion that requires it is installed. */
    public function testTheCoreUninstallNamesTheOtherCompanionAndAsksForABackup(): void
    {
        $section = $this->section('Uninstall');
        $found = preg_match(
            '/^php bin\/magento module:uninstall .*\bBlueFairy_MegaMenu(?![A-Za-z]).*$/m',
            $section,
            $command,
            PREG_OFFSET_CAPTURE
        );
        self::assertSame(1, $found, 'the README does not show how to uninstall the core module');

        self::assertStringContainsString('--remove-data', $command[0][0]);
        self::assertStringContainsString('BlueFairy_MegaMenuGraphQl', $command[0][0]);
        self::assertStringContainsString('database backup', substr($section, 0, $command[0][1]));
    }

    #[DataProvider('promises')]
    public function testAPromiseIsFound(string $text): void
    {
        self::assertNotSame([], array_filter($this->sentences($text), $this->isPromise(...)));
    }

    /** @return array<string, array{string}> */
    public static function promises(): array
    {
        return [
            'the heading that shipped' => ["## Disabling\n\n### Disable (keeps database tables and all configuration data)\n\nText."],
            'a wrapped sentence' => ["If you disable the module, the database\ntables remain."],
            'a wrapped quotation' => ["> After `module:disable` all menu items\n> are kept."],
            'the data is not deleted' => ['Disabling the extension: your data is not deleted.'],
            'nothing is lost' => ['Use `module:disable` to pause the menu; nothing is lost.'],
            'a list item' => ["Two ways:\n- uninstall it\n- disable it, which leaves the settings intact"],
        ];
    }

    #[DataProvider('trueSentences')]
    public function testATrueSentenceIsNotAPromise(string $text): void
    {
        self::assertSame([], array_values(array_filter($this->sentences($text), $this->isPromise(...))));
    }

    /** @return array<string, array{string}> */
    public static function trueSentences(): array
    {
        return [
            'what disabling does' => ['The next `setup:upgrade` that runs while the module is disabled deletes its tables.'],
            'two sentences' => ['Do not disable the module. The uploaded image files stay on disk.'],
            'two table rows' => ["| Disable | a mass action |\n| Delete | the rows stay until you confirm |"],
        ];
    }

    private function isPromise(string $sentence): bool
    {
        foreach (self::PROMISE as $part) {
            if (preg_match($part, $sentence) !== 1) {
                return false;
            }
        }

        return true;
    }

    /**
     * The sentences of a document, each on one line. Headings, table rows and list items stand alone.
     *
     * @param string $text
     * @return string[]
     */
    private function sentences(string $text): array
    {
        $text = (string) preg_replace('/^>\h?/m', '', $text);
        $text = (string) preg_replace(
            '/\n(?=\h*(?:[#|]|[*-]\h|```|\d+\.\h|<\/?(?:li|p|h\d|tr|td|ul)\b))/',
            "\n\n",
            $text
        );

        $sentences = [];
        foreach (preg_split('/\n\h*\n/', $text) ?: [] as $paragraph) {
            foreach (preg_split('/(?<=[.!?]|[.!?]\*\*)\s+/', $this->oneLine($paragraph)) ?: [] as $sentence) {
                if ($sentence !== '') {
                    $sentences[] = $sentence;
                }
            }
        }

        return $sentences;
    }

    private function oneLine(string $text): string
    {
        return trim((string) preg_replace('/\s+/', ' ', (string) preg_replace('/^>\h?/m', '', $text)));
    }

    private function section(string $heading): string
    {
        $found = preg_match(
            '/^### ' . preg_quote($heading, '/') . '[^\n]*\n.*?(?=^##|\z)/ms',
            $this->read('README.md'),
            $section
        );
        self::assertSame(1, $found, 'the README has no section "' . $heading . '"');

        return $section[0];
    }

    private function unreleasedChanges(): string
    {
        // Released entries are history and stay as they were. Right after a release there is no such part.
        preg_match('/^## Unreleased\n.*?(?=^## |\z)/ms', $this->read('CHANGELOG.md'), $changes);

        return $changes[0] ?? '';
    }

    private function read(string $relative): string
    {
        $path = dirname(__DIR__, 3) . '/' . $relative;
        self::assertFileExists($path);

        return (string) file_get_contents($path);
    }
}
