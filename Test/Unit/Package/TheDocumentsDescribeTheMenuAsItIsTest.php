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
            'a cache that going back empties' => [
                '/cache reset|panel cache is cleared/i',
                'desktop.phtml',
                'if (event.persisted) { this.open = false; this.hoverOpened = false; }',
            ],
            'a log of the queries' => [
                '/logs GraphQL queries|debug\.log` for GraphQL/i',
                'desktop.phtml',
                "console.error('[MegaMenu] panel fetch failed",
            ],
            'http(s) addresses only' => [
                '/URLs are validated to begin with/i',
                'desktop.phtml',
                '/^https?:\/\//i.test(url) || /^\/(?!\/)/.test(url)',
            ],
            'GraphQL errors or timeouts in the console' => [
                '/Console\) for GraphQL errors|browser console for (?:network errors or timeout|the `\[MegaMenu)'
                    . '|a failed panel fetch is reported/i',
                'desktop.phtml',
                'if (data.errors || !data.data || !data.data.megaMenuPanel) { '
                    . 'this.panelErrors[itemId] = Date.now(); } else {',
            ],
            'event handlers of a block that run' => [
                '/attributes will fire|block rendering will execute scripts/i',
                'desktop.phtml',
                "if (name.startsWith('on') || name === 'srcdoc' || ALPINES.test(name)) { "
                    . "askElement(el, 'removeAttribute', attribute);",
            ],
            'a skeleton in the shape of the panel' => [
                '/skeleton (?:mimics|fades out)|placeholder columns/i',
                'desktop.phtml',
                '<template x-if="showSkeleton"> <div class="megamenu-panel-skeleton animate-pulse space-y-2"',
            ],
            'a placeholder that stays after a timeout' => [
                '/skeleton stays|shows the skeleton instead|without being marked as failed/i',
                'desktop.phtml',
                '} catch (e) { this.panelErrors[itemId] = Date.now();',
            ],
            'a panel without a delay' => ['/appears immediately/i', 'desktop.phtml', 'const HOVER_DELAY_MS = 120;'],
            'a category without a mega menu that is always a link' => [
                '/do not have mega menu enabled appear as/i',
                'desktop.phtml',
                '<?php elseif (!empty($childData)): ?> <ul',
            ],
            'a request at every opening after a failure' => [
                '/next opening (?:of the panel )?(?:asks|fetches) again|again the next time (?:it|the panel) opens\. Check'
                    . '|fetched again the next time it opens|After a failure or a timeout it asks again\./i',
                'desktop.phtml',
                'const PANEL_RETRY_MS = 15 * 1000;',
            ],
            'panels that open side by side' => [
                '/toggle its panel independently/i',
                'desktop.phtml',
                'this.$dispatch(\'megamenu-item-opened\');',
            ],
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

    /** hyva_default.xml comes after default.xml, so our template replaces one that a theme names there. */
    public function testTheReadmeSaysWhereAThemeNamesItsOwnMenuTemplate(): void
    {
        self::assertStringContainsString(
            'template="BlueFairy_MegaMenuHyva::html/header/menu/desktop.phtml"',
            $this->read('view/frontend/layout/hyva_default.xml'),
            'the menu has changed'
        );
        self::assertSame(2, preg_match_all('/`default\.xml`.*?is not used, also while/', $this->read('README.md')));
    }

    /** M2MAP-1242: a CMS block of text, pictures and links is kept, one with a widget is not. */
    public function testTheDocumentsSayWhichPanelsAreBuiltForEachRequest(): void
    {
        foreach (['README.md', 'FEATURES.md', 'CHANGELOG.md'] as $document) {
            $text = $this->read($document);
            self::assertStringNotContainsString('featured products or a CMS block', $text, $document);
            $named = substr_count($text, 'with a CMS block that has a widget');
            self::assertGreaterThan(0, $named, $document);
            self::assertSame(
                $named,
                substr_count($text, 'with a CMS block that has a widget or another code in double braces'),
                $document . ' names only a widget: a CDN rule could keep the prices of another code'
            );
            self::assertMatchesRegularExpression('/only text, pictures and links is kept/', $text, $document);
        }
        self::assertStringContainsString('not written as `{{...}}`, cannot be recognised', $this->read('README.md'));
    }

    /**
     * M2MAP-1254: with Category Permissions on, a cache in front of the store keeps the panels, because the menu names
     * its cache id. The documents said that every panel is built.
     */
    public function testTheDocumentsSayWhoKeepsThePanelsWithCategoryPermissionsOn(): void
    {
        $menu = $this->read(self::TEMPLATES . 'desktop.phtml');
        self::assertStringContainsString("headers['X-Magento-Cache-Id'] = panelId;", $menu, 'the menu has changed');
        self::assertStringContainsString("const PANEL_ID_KEY = 'bluefairy-megamenu-panels';", $menu);
        foreach (['README.md', 'FEATURES.md', 'CHANGELOG.md'] as $document) {
            self::assertDoesNotMatchRegularExpression(
                '/Category Permissions are on, (?:every|each|the) panels?|The panels are not: each one/i',
                $this->read($document),
                $document
            );
            self::assertMatchesRegularExpression(
                '/Varnish or (?:a CDN such as )?Fastly keeps the panels for each customer group/',
                $this->read($document),
                $document
            );
            self::assertMatchesRegularExpression(
                "/Magento's built-in page cache keeps (?:none of them|no panels)/",
                $this->read($document),
                $document
            );
        }
    }

    /**
     * M2MAP-1254: a panel for another customer group than the page's is not shown. The README said that signed-in
     * customers get a guest's panels where GraphQL does not use the session, also with Category Permissions on.
     */
    public function testTheDocumentsSayWhenThePlainLinksShowWithCategoryPermissionsOn(): void
    {
        $menu = $this->read(self::TEMPLATES . 'desktop.phtml');
        self::assertStringContainsString(
            "if (group && group !== this.pageGroup) {",
            $menu,
            'the menu has changed'
        );
        self::assertStringContainsString("this.graphqlPath = ''; this.keepPanelId('');", $menu, 'the menu has changed');
        foreach (['README.md', 'FEATURES.md', 'CHANGELOG.md'] as $document) {
            $text = $this->read($document);
            self::assertMatchesRegularExpression(
                '/`graphql\/session\/disable` is 1\)[^`]{0,3}signed-in customers (?:then )?always see the plain links/i',
                $text,
                $document
            );
            self::assertDoesNotMatchRegularExpression(
                "/(?:of|for) a guest\b[^.]*Category Permissions|a guest's panels?\b[^.]*Category Permissions/i",
                $text,
                $document
            );
            self::assertStringContainsString('until the next page is loaded', $text, $document);
        }
    }

    /** M2MAP-1254: after a visit to another tab or window the menu asks for one panel without the cache id. */
    public function testTheDocumentsSayWhichPanelsMagentoStillBuilds(): void
    {
        $menu = $this->read(self::TEMPLATES . 'desktop.phtml');
        self::assertStringContainsString('@blur.window="onLeave"', $menu, 'the menu has changed');
        foreach (['README.md', 'FEATURES.md', 'CHANGELOG.md'] as $document) {
            $text = $this->read($document);
            self::assertStringContainsString(
                'After the shopper has been in another tab or window, Magento builds the next panel',
                $text,
                $document
            );
            self::assertStringContainsString(
                'customer group, store view, currency and tax rate are the same, '
                    . 'and with Adobe Commerce B2B their company too',
                $text,
                $document
            );
        }
    }

    /** M2MAP-1254: the menu needs both headers, which something in front of the store can remove. */
    public function testTheReadmeNamesTheHeadersTheMenuReads(): void
    {
        $menu = $this->read(self::TEMPLATES . 'desktop.phtml');
        preg_match_all("/response\.headers\.get\('([^']+)'\)/", $menu, $read);
        self::assertCount(2, $read[1], 'the menu has changed');
        preg_match('/removes response headers, let (.*?) through/', $this->read('README.md'), $named);
        foreach ($read[1] as $header) {
            self::assertStringContainsString('`' . $header . '`', $named[1] ?? '');
        }
    }

    /** M2MAP-1254: a merchant has to tell shoppers what their browser stores. */
    public function testTheReadmeNamesWhatTheBrowserKeeps(): void
    {
        self::assertStringContainsString(
            "in the browser's session storage, under `bluefairy-megamenu-panels`",
            $this->read('README.md')
        );
    }

    /** M2MAP-1349: a shop in another language has to translate the texts that Hyvä does not have. */
    public function testTheReadmeNamesTheTextsToTranslate(): void
    {
        // Hyvä's own menu and sliders have these, so the theme's translation has them too.
        $hyvas = ['Close menu', 'Main menu', 'Open menu', 'Press to skip carousel', 'See all %1'];
        $texts = [];
        foreach (['desktop.phtml', 'mobile.phtml'] as $template) {
            $menu = $this->read(self::TEMPLATES . $template);
            $count = preg_match_all("/__\(\s*'([^']+)'/", $menu, $found);
            self::assertSame(preg_match_all('/\b__\(/', $menu), $count, 'a text is written in another way');
            array_push($texts, ...$found[1]);
        }
        $own = array_values(array_diff(array_unique($texts), $hyvas));
        sort($own);

        $isFound = preg_match('/### Translations (.*?) ---/', $this->read('README.md'), $section);
        self::assertSame(1, $isFound, 'the README says nothing of translations');
        preg_match_all('/- `([^`]+)`/', $section[1], $named);
        sort($named[1]);
        self::assertSame($own, $named[1]);
    }

    /** The labels of the core module's forms, which are not in this package. */
    public function testNoDocumentGivesAFieldANameTheAdminDoesNotShow(): void
    {
        foreach (self::DOCUMENTS as $document) {
            self::assertDoesNotMatchRegularExpression(
                '/Is Enabled(?:\*\*)? =|Featured Type (?:=|is set)|\*\*Label Text\*\* set'
                    . '|Label Badge (?:Text|Color|Icon)'
                    . '|\*\*Mega Menu\*\* tab|Show Banner on Mobile, per store and per category'
                    . '|`sort_order` to NULL in the admin/',
                $this->read($document),
                $document
            );
        }
        self::assertStringContainsString('**Enable Mega Menu**', $this->read('README.md'));
        self::assertStringContainsString('**Featured Content Type = Image**', $this->read('FEATURES.md'));
    }

    /** Both documents list what sanitizeCmsHtml() removes: all of it, and nothing it leaves in place. */
    public function testTheDocumentsListEverythingTakenOutOfACmsBlock(): void
    {
        $menu = $this->read(self::TEMPLATES . 'desktop.phtml');
        self::assertSame(1, preg_match(
            "/root\.querySelectorAll\( '([^']+)' \+ '([^']+)' \)\.forEach\(el => el\.remove\(\)\)/",
            $menu,
            $elements
        ));
        self::assertSame(1, preg_match("/const urlAttributes = \[(.*?)\]/", $menu, $attributes));
        self::assertSame(1, preg_match('~/\^\(([a-z|]+)\):/\.test\(~', $menu, $schemes));
        self::assertSame(1, preg_match('~const ALPINES = /\^\(\?:([^)]+)\)/;~', $menu, $alpines));
        self::assertStringContainsString(
            "if (name.startsWith('on') || name === 'srcdoc' || ALPINES.test(name)) {",
            $menu
        );
        self::assertStringContainsString("root.querySelectorAll('style').forEach(el => {", $menu);

        $removed = [
            'the elements ' . $this->inWords(explode(', ', $elements[1] . $elements[2]), 'and'),
            "every `style` element but Page Builder's, which the server has marked",
            'every attribute whose name starts with '
                . $this->inWords(['on', ...explode('|', $alpines[1])], 'or') . ', and `srcdoc`',
            'the attributes ' . $this->inWords(explode(', ', str_replace("'", '', $attributes[1])), 'and'),
            'where the value starts with ' . $this->inWords(
                array_map(static fn (string $scheme): string => $scheme . ':', explode('|', $schemes[1])),
                'or'
            ),
            'Everything else stays',
        ];
        foreach (['README.md', 'FEATURES.md'] as $document) {
            foreach ($removed as $words) {
                self::assertStringContainsString($words, $this->read($document), $document);
            }
        }
    }

    /** M2MAP-1350: a merchant who has put something with Alpine into a block learns that it stops in a panel. */
    public function testTheDocumentsSayThatNothingWithAlpineWorksInAPanelButHyvasSlider(): void
    {
        $menu = $this->read(self::TEMPLATES . 'desktop.phtml');
        self::assertStringContainsString("this.startSlider(slider, 'megamenu-snap-'", $menu, 'the menu has changed');
        $left = [
            'What a style, a class or a closed `<dialog>` hides stays hidden',
            'what is in a `<template>` is not there',
            'what Alpine.js would fill in stays empty or shows its placeholder',
            'A window that lies over the page, such as a size chart that opens on a click, is left out',
            'A block with nothing but such a window, with a text in it, keeps its button, and its panel is empty',
            "unless a further box with a class or an ID of your own is round it, which your theme's styles can fill",
            'its default theme 1.4 or later',
        ];
        $sentences = [
            'README.md' => ['or Alpine.js, does not work in a panel', "Hyvä's own slider, that of", ...$left,
                'only what Alpine.js fills in'],
            'FEATURES.md' => ['nothing in a block that needs Alpine.js works in a panel',
                "Hyvä's slider for other content than products, that of", ...$left, 'only what Alpine.js fills in',
                'only something that Alpine.js fills in'],
            'CHANGELOG.md' => ['needs Alpine.js, such as a list that opens on a click, it no longer works in a panel',
                "Hyvä's own slider, that of", 'still turns with its arrows and dots', ...$left],
        ];
        foreach ($sentences as $document => $words) {
            foreach ($words as $part) {
                self::assertStringContainsString($part, $this->read($document), $document);
            }
        }
    }

    /** M2MAP-1350: the browser says what lies over the page, not the names of classes. */
    public function testTheDocumentsSayWhichWindowsAreLeftOut(): void
    {
        $menu = $this->read(self::TEMPLATES . 'desktop.phtml');
        self::assertStringContainsString("if (getComputedStyle(el).position === 'fixed') {", $menu);
        self::assertStringContainsString("each('[' + TOGGLED + '], [' + TOGGLED + '] *'", $menu);
        self::assertStringContainsString('const SHOWS = /^x-show(?:\.|$)/;', $menu);
        self::assertStringContainsString(
            "if (SHOWS.test(name)) { askElement(el, 'setAttribute', TOGGLED, ''); }",
            $menu
        );
        foreach (['README.md', 'FEATURES.md'] as $document) {
            self::assertStringContainsString(
                'each element with `x-show`, and each one inside it, to which your styles give `position: fixed`',
                $this->read($document),
                $document
            );
        }
    }

    /** M2MAP-1350: who updates is told before the update, not only where the cleaning is described. */
    public function testTheReadmeSaysBeforeAnUpdateThatABlockWithAlpineStops(): void
    {
        $readme = (string) file_get_contents(dirname(__DIR__, 3) . '/README.md');
        self::assertSame(1, preg_match('/^## Before You Update\n.*?(?=^## )/ms', $readme, $section));
        foreach (['needs Alpine.js', 'stops working in a panel', 'in an open panel', '`<details>`'] as $words) {
            self::assertStringContainsString($words, $section[0]);
        }
        $changes = (string) file_get_contents(dirname(__DIR__, 3) . '/CHANGELOG.md');
        self::assertMatchesRegularExpression('/^- .*Alpine\.js.*"Before You Update"/m', $changes);
    }

    /**
     * `a`, `b` and `c`.
     *
     * @param list<string> $names
     */
    private function inWords(array $names, string $word): string
    {
        $quoted = array_map(static fn (string $name): string => '`' . $name . '`', $names);
        $last = (string) array_pop($quoted);

        return implode(', ', $quoted) . ' ' . $word . ' ' . $last;
    }

    public function testTheFeatureListPutsACmsBlockAboveTheLinks(): void
    {
        $menu = $this->read(self::TEMPLATES . 'desktop.phtml');
        $block = strpos($menu, 'x-html="cmsBlockHtml"');
        $links = strpos($menu, '<div class="megamenu-columns ');
        self::assertIsInt($block);
        self::assertIsInt($links);
        self::assertLessThan($links, $block);

        self::assertStringContainsString(
            "renders an active CMS block above the links, across the panel's width",
            $this->read('FEATURES.md')
        );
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

    public function testTheReadmeNamesEveryAlpineObjectOfTheTemplates(): void
    {
        preg_match_all(
            "/Alpine\.data\('(\w+)'/",
            $this->read(self::TEMPLATES . 'desktop.phtml') . $this->read(self::TEMPLATES . 'mobile.phtml'),
            $registered
        );
        self::assertCount(5, $registered[1]);
        self::assertSame(
            1,
            preg_match('/### Alpine\.js Components (.*?) ### /', $this->read('README.md'), $section)
        );
        preg_match_all('/- \*\*`(\w+)`\*\*/', $section[1], $named);

        self::assertSame($registered[1], $named[1]);
        self::assertStringContainsString('registers five Alpine data objects', $section[1]);
    }

    /** The core module renders the block with Magento's CMS filter before it is sent. */
    public function testTheDocumentsSayThatDirectivesInACmsBlockAreRendered(): void
    {
        self::assertDoesNotMatchRegularExpression('/NOT be parsed|returned as-is/i', $this->read('README.md'));
        foreach (['README.md', 'FEATURES.md'] as $document) {
            self::assertStringContainsString("through Magento's CMS filter", $this->read($document), $document);
        }
    }

    /** has_panel is a field of the megaMenu query, worked out for each answer; no table has it. */
    public function testNoDocumentLooksForHasPanelInTheDatabase(): void
    {
        foreach (self::DOCUMENTS as $document) {
            self::assertDoesNotMatchRegularExpression(
                '/has_panel[^.]{0,20} in the database/',
                $this->read($document),
                $document
            );
        }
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

    /** The browser checks of the Hyvä menu run in Chromium only. */
    public function testTheListingNamesTheBrowserTheChecksRunIn(): void
    {
        $listing = $this->read('docs/MARKETING.txt');
        self::assertDoesNotMatchRegularExpression('/Firefox|WebKit|Safari/i', $listing);
        self::assertStringContainsString('in Chromium at desktop and phone size', $listing);
    }

    /** Without the GraphQL companion the menu works, with plain links in its panels. */
    public function testTheReadmeEnablesTheMenuWithoutTheGraphQlCompanionToo(): void
    {
        $readme = $this->read('README.md');
        self::assertStringContainsString('- BlueFairy_MegaMenuGraphQl (recommended', $readme);
        self::assertStringContainsString('module:enable BlueFairy_MegaMenu BlueFairy_MegaMenuHyva ```', $readme);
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
