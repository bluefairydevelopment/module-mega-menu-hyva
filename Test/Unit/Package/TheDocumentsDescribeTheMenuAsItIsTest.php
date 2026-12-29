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
 * What the documents say about the menu, held against the two templates that draw it. The phone menu has one list of
 * subcategories open at a time, which slides over the menu; nothing opens in place and no chevron turns.
 */
#[CoversNothing]
class TheDocumentsDescribeTheMenuAsItIsTest extends TestCase
{
    private const DOCUMENTS = ['README.md', 'FEATURES.md', 'docs/MARKETING.txt'];

    private const TEMPLATES = 'view/frontend/templates/html/header/menu/';

    /** A file of the package, on one line. */
    private function read(string $file): string
    {
        $path = dirname(__DIR__, 3) . '/' . $file;
        self::assertFileExists($path);

        return trim((string) preg_replace('/\s+/', ' ', (string) file_get_contents($path)));
    }

    /**
     * What a document may not say, and the piece of a template that proves it wrong.
     *
     * @return array<string, array{string, string, string}>
     */
    public static function wrongDescriptions(): array
    {
        $slides = 'x-transition:enter-start="opacity-0 translate-x-8"';
        $oneAtATime = "item.toggleAttribute('inert', this.isOpen)";
        $chevron = "chevronRightHtml('', 20, 20";

        return [
            // The names of the pictures, mobile-accordion-*.png, are older than the menu and stay.
            'an accordion' => ['/(?<!mobile-)accordion/i', 'mobile.phtml', $slides],
            'several lists open at once' => ['/multiple open|expanded simultaneously/i', 'mobile.phtml', $oneAtATime],
            'a chevron that turns on the phone' => [
                '/rotating chevron|chevron (?:icon )?(?:that )?rotat|rotation is animated/i',
                'mobile.phtml',
                $chevron,
            ],
            'columns side by side' => ['/columns sit on one row/i', 'desktop.phtml', 'megamenu-columns flex flex-col'],
            'a column of 200 px' => ['/200 ?px/i', 'desktop.phtml', "hasFeatured ? ' minmax(0, 1fr)'"],
            'another name of the query' => ['/mega_menu_panel/', 'desktop.phtml', 'megaMenuPanel(category_id:'],
        ];
    }

    #[DataProvider('wrongDescriptions')]
    public function testNoDocumentSaysWhatTheTemplateDoesNotDo(string $wrong, string $template, string $proof): void
    {
        self::assertStringContainsString($proof, $this->read(self::TEMPLATES . $template), 'the menu has changed');
        foreach (self::DOCUMENTS as $document) {
            self::assertDoesNotMatchRegularExpression($wrong, $this->read($document), $document);
        }
    }

    /** Both forms of the core module offer 1 to 6. */
    public function testNoDocumentGivesTheCategoryPageOtherColumnCounts(): void
    {
        foreach (self::DOCUMENTS as $document) {
            self::assertDoesNotMatchRegularExpression(
                '/2, 3 or 4|2 to 4 from the category/',
                $this->read($document),
                $document
            );
        }
        self::assertStringContainsString('1 to 6', $this->read('FEATURES.md'));
    }

    public function testEveryQueryInTheDocumentsIsTheOneTheMenuSends(): void
    {
        self::assertSame(
            1,
            preg_match('/const PANEL_QUERY = `(.*?)`;/', $this->read(self::TEMPLATES . 'desktop.phtml'), $sent)
        );
        foreach (['README.md', 'FEATURES.md'] as $document) {
            preg_match_all('/```graphql (.*?) ```/', $this->read($document), $shown);
            self::assertNotSame([], $shown[1], $document . ' shows no query');
            foreach ($shown[1] as $query) {
                self::assertSame(trim($sent[1]), trim($query), $document);
            }
        }
    }

    public function testTheCaptionOfTheProductsSaysThatThePricesAreLeftOut(): void
    {
        self::assertMatchesRegularExpression(
            '~!\[[^\]]*shop shows [^\]]*price[^\]]*left out of this picture[^\]]*\]'
                . '\(docs/images/desktop-panel-featured-products\.png\)~',
            $this->read('FEATURES.md')
        );
    }
}
