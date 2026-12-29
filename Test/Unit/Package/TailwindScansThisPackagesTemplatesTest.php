<?php

/**
 * Copyright © 2026 Blue Fairy Development. All rights reserved.
 */

declare(strict_types=1);

namespace BlueFairy\MegaMenuHyva\Test\Unit\Package;

use BlueFairy\MegaMenuHyva\ViewModel\LabelIconRenderer;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * M2MAP-612 (ported from the canonical module-jira-hyva / packagist-provisioner-hyva
 * test, M2MAP-609) + M2MAP-230.
 *
 * Hyvä's Tailwind build scans the THEME, not module directories. A module's
 * utility classes reach the compiled stylesheet only if its own
 * view/frontend/tailwind/module.css declares an `@source` glob over its
 * templates. module-jira-hyva shipped that file with NO `@source` at all - a
 * comment explaining what `@source` does, and `npx hyva-sources` emitted an
 * `@import` that imported a comment. Nothing else in a package's gates can see
 * this: phpcs and phpstan do not read CSS, phpunit is green across it, and the
 * storefront returns 200 with the right markup either way.
 *
 * The predecessor test here (TailwindSourcesReachTheThemeBuildTest) asserted a
 * single weak substring match for `@source` and used the NAIVE comment stripper (a general block-comment regex), which eats a globstar
     * path: a globstar templates path contains an opening and closing comment marker. This port brings the canonical stripper and its three
 * controls, and adds a coverage check that models Tailwind's `**` correctly:
 * this package's templates sit four directories deep
 * (view/frontend/templates/html/header/menu/), which PHP glob() cannot reach
 * through `**`, so the check translates the glob to a regex instead.
 *
 * The M2MAP-230 assertions (the registration observer, its PSR-4 autoload, and
 * the literal Alpine class tokens) are kept - they guard the OTHER half of "the
 * classes reach the build" and have no equivalent in the canonical test.
 */
#[CoversNothing]
class TailwindScansThisPackagesTemplatesTest extends TestCase
{
    private const SOURCE_FILE = '/view/frontend/tailwind/module.css';

    private static function packageRoot(): string
    {
        return dirname(__DIR__, 3);
    }

    private static function moduleCss(): string
    {
        $path = self::packageRoot() . self::SOURCE_FILE;
        self::assertFileExists($path, 'the Tailwind registration file is missing entirely');
        $css = file_get_contents($path);
        self::assertIsString($css, 'the Tailwind registration file is unreadable');

        return $css;
    }

    /**
     * Strip block comments. The defect class is a file whose ONLY mention of
     * `@source` is inside a comment, so a plain substring search would pass on
     * the broken state.
     */
    private static function directives(string $css): string
    {
        // As in CSS, a comment starts at any `/*` outside a quoted string, with or
        // without a space after it, and ends at the next `*/`, or at the end of the
        // file when nobody closed it. Quoted strings are stepped over first, because
        // the glob `"../templates/**/*.phtml"` holds both marks: a strip that ignores
        // quotes turns it into `../templates*.phtml`.
        // testTheStripperDoesNotEatAGlobstarPath is the control.
        $live = preg_replace('~(?:"[^"\n]*"|\'[^\'\n]*\')(*SKIP)(*FAIL)|/\*[\s\S]*?(?:\*/|\z)~', '', $css);
        self::assertIsString($live, 'the comments could not be removed: ' . preg_last_error_msg());

        return $live;
    }

    /**
     * Translate a shell/Tailwind glob to an anchored regex that honours `**`
     * (zero or more directory segments) - which PHP glob() does not. This is how
     * the Tailwind 4 scanner reads the `@source` pattern; the coverage test
     * below depends on modelling it, not on glob().
     */
    private static function globToRegex(string $glob): string
    {
        $out = '';
        $len = strlen($glob);
        for ($i = 0; $i < $len; $i++) {
            $c = $glob[$i];
            if ($c === '*') {
                if (($glob[$i + 1] ?? '') === '*') {
                    // `**/` -> zero or more path segments; `**` alone -> anything.
                    if (($glob[$i + 2] ?? '') === '/') {
                        $out .= '(?:[^/]+/)*';
                        $i += 2;
                    } else {
                        $out .= '.*';
                        $i += 1;
                    }
                } else {
                    $out .= '[^/]*';
                }
            } elseif ($c === '?') {
                $out .= '[^/]';
            } else {
                $out .= preg_quote($c, '#');
            }
        }

        return '#^' . $out . '$#';
    }

    /** Every `@source "<glob>"` in the registration file, comments stripped. */
    private static function sourceGlobs(): array
    {
        $directives = self::directives(self::moduleCss());
        preg_match_all('/@source\s+"([^"]+)"/', $directives, $m);

        return $m[1];
    }

    /**
     * What a Tailwind 3 theme scans: the globs of tailwind.config.js, which stand in one `content` list.
     *
     * @return list<string>
     */
    private static function tailwind3Globs(): array
    {
        $path = self::packageRoot() . '/view/frontend/tailwind/tailwind.config.js';
        self::assertFileExists($path, 'a theme built with Tailwind 3 scans none of this package\'s templates');
        self::assertSame(
            1,
            preg_match(
                '/^module\.exports = \{\s*content: \[([^\]]*)\]\s*\};\s*$/m',
                self::directives((string) file_get_contents($path)),
                $content
            ),
            'tailwind.config.js does not export one content list'
        );
        preg_match_all('/\'([^\']+)\'/', $content[1] ?? '', $globs);

        return $globs[1];
    }

    /** Absolute path a glob resolves against: the tailwind/ directory it lives in. */
    private static function base(): string
    {
        return self::packageRoot() . '/view/frontend/tailwind/';
    }

    /**
     * True if $absoluteFile is reached by $glob (relative to the tailwind dir),
     * with `**` treated as recursive. Resolves the non-glob prefix on disk so
     * the `../` is normalised the same way for pattern and file.
     */
    private static function globReaches(string $glob, string $absoluteFile): bool
    {
        $firstStar = strcspn($glob, '*?');
        $prefix = substr($glob, 0, $firstStar);
        $suffix = substr($glob, $firstStar);

        $prefixDir = realpath(self::base() . $prefix);
        if ($prefixDir === false) {
            return false;
        }
        $prefixDir = rtrim($prefixDir, '/') . '/';

        $file = realpath($absoluteFile);
        if ($file === false || !str_starts_with($file, $prefixDir)) {
            return false;
        }

        $remainder = substr($file, strlen($prefixDir));

        return (bool) preg_match(self::globToRegex($suffix), $remainder);
    }

    private static function shippedTemplates(): array
    {
        $dir = self::packageRoot() . '/view/frontend/templates';
        if (!is_dir($dir)) {
            return [];
        }
        $found = [];
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS));
        foreach ($it as $file) {
            if ($file->isFile() && $file->getExtension() === 'phtml') {
                $found[] = $file->getPathname();
            }
        }

        return $found;
    }

    public function testTheRegistrationFileDeclaresAtLeastOneSourceDirective(): void
    {
        self::assertMatchesRegularExpression(
            '/@source\b/',
            self::directives(self::moduleCss()),
            'view/frontend/tailwind/module.css declares no @source outside its comments, so Hyvä '
            . 'imports the file and scans none of this package\'s templates'
        );
    }

    /**
     * A comment put around a line with `**` in its glob ends inside that glob, and the
     * rest of the line is left behind as broken CSS.
     */
    public function testNoCommentEndsInsideAGlob(): void
    {
        $unquoted = preg_replace('~"[^"\n]*"|\'[^\'\n]*\'~', '', self::directives(self::moduleCss()));

        self::assertIsString($unquoted);
        self::assertStringNotContainsString(
            '*/',
            $unquoted,
            'view/frontend/tailwind/module.css has a comment that ends too early, inside a glob'
        );
    }

    /**
     * Without its `;` a line runs on into the next one: Tailwind reads both as one path, finds no template and
     * says nothing. `@source not` takes files out again.
     */
    public function testEverySourceLineIsOneQuotedGlobWithItsSemicolon(): void
    {
        $directives = self::directives(self::moduleCss());

        self::assertSame(
            preg_match_all('/@source\b/', $directives),
            preg_match_all('/^\h*@source\h+"[^"\n]+"\h*;\h*$/m', $directives),
            'a line of view/frontend/tailwind/module.css is not of the form @source "path";'
        );
    }

    public function testTheSourceGlobReachesEveryTemplateThisPackageShips(): void
    {
        $globs = self::sourceGlobs();
        self::assertNotEmpty($globs, 'no quoted @source glob to check');

        $templates = self::shippedTemplates();
        // A floor, not an exact count: an empty search space must not pass. Two
        // templates ship today (desktop.phtml, mobile.phtml); if that drops to
        // zero the coverage loop below would be trivially satisfied.
        self::assertGreaterThanOrEqual(
            2,
            count($templates),
            'fewer templates found than this package ships - the search space is wrong'
        );

        foreach ($templates as $template) {
            $covered = false;
            foreach ($globs as $glob) {
                if (self::globReaches($glob, $template)) {
                    $covered = true;
                    break;
                }
            }
            self::assertTrue(
                $covered,
                sprintf(
                    '%s is not reached by any @source glob (%s), so every utility used only there is '
                    . 'absent from the compiled stylesheet',
                    str_replace(self::packageRoot() . '/', '', $template),
                    implode(', ', $globs)
                )
            );
        }
    }

    public function testATailwind3ThemeScansTheSameTemplates(): void
    {
        self::assertSame(self::sourceGlobs(), self::tailwind3Globs());
    }

    /** `navy` is a colour of older Hyvä themes: elsewhere the build has no rule for it, and says nothing. */
    public function testNoTemplateUsesTheColourNavy(): void
    {
        foreach (self::shippedTemplates() as $template) {
            self::assertDoesNotMatchRegularExpression(
                '/-navy\b/',
                (string) file_get_contents($template),
                basename($template)
            );
        }
    }

    /** The icon of a label gets its class from PHP, which neither scan reads. */
    public function testTheClassOfTheLabelIconStandsInATemplateToo(): void
    {
        $templates = implode("\n", array_map(
            static fn (string $file): string => (string) file_get_contents($file),
            self::shippedTemplates()
        ));

        foreach (explode(' ', LabelIconRenderer::CSS_CLASS) as $class) {
            self::assertMatchesRegularExpression(
                '/class="(?:[^"]*\s)?' . preg_quote($class, '/') . '(?:\s[^"]*)?"/',
                $templates,
                $class . ' is in no template, so the theme\'s stylesheet may not have it'
            );
        }
    }

    /**
     * The control. A glob is a claim about a search space, worth nothing until it
     * has been seen to EXCLUDE something. hyva_default.xml sits under
     * view/frontend/layout - outside templates/ and not a .phtml - so the glob
     * must not reach it. If it did, this test could not tell a covered template
     * from an uncovered one.
     */
    public function testTheGlobCheckRejectsAFileOutsideIt(): void
    {
        $outside = self::packageRoot() . '/view/frontend/layout/hyva_default.xml';
        self::assertFileExists($outside, 'the specimen this control needs does not exist');

        $reached = false;
        foreach (self::sourceGlobs() as $glob) {
            if (self::globReaches($glob, $outside)) {
                $reached = true;
            }
        }

        self::assertFalse(
            $reached,
            'the @source glob matches a layout XML file, so it is broader than intended and this '
            . 'test cannot distinguish a covered template from an uncovered one'
        );
    }

    /**
     * The comment-stripping control: prove the stripper removes a planted
     * `@source` inside a comment, so the first test cannot pass on prose.
     */
    public function testACommentedOutSourceDoesNotCountAsADeclaration(): void
    {
        $specimen = "/*\n * See the @source directive.\n */\n";
        self::assertDoesNotMatchRegularExpression(
            '/@source\b/',
            self::directives($specimen),
            'the comment stripper leaves @source mentions inside comments, which is exactly how the '
            . 'original defect read as cured'
        );

        $specimen .= '@source "../templates/**/*.phtml";' . "\n";
        self::assertMatchesRegularExpression(
            '/@source\b/',
            self::directives($specimen),
            'the comment stripper removed a real directive'
        );
    }

    /**
     * The stripper on whole specimens: which `@source` lines are live, and with which glob.
     *
     * The directives are counted as well as their globs, because a half-eaten line such as
     * `@source "../templates` has no complete glob and would otherwise read as absent.
     *
     * @param string $css
     * @param list<string> $liveGlobs
     */
    #[DataProvider('commentedStylesheetProvider')]
    public function testOnlyLiveSourceLinesAreLeftAfterStripping(string $css, array $liveGlobs): void
    {
        $directives = self::directives($css);
        preg_match_all('/@source\s+"([^"]+)"/', $directives, $m);

        self::assertSame($liveGlobs, $m[1], 'the wrong @source globs count as live');
        self::assertSame(
            count($liveGlobs),
            preg_match_all('/@source\b/', $directives),
            'the wrong number of @source directives count as live'
        );
    }

    /**
     * @return array<string, array{string, list<string>}>
     */
    public static function commentedStylesheetProvider(): array
    {
        $glob = '../templates/**/*.phtml';
        $live = '@source "' . $glob . '";';
        $old = '@source "../old/*.phtml";';

        return [
            'disabled with a doc comment' => ["/** {$old} */\n", []],
            'disabled with a doc comment without a space' => ["/**{$old}*/\n", []],
            'disabled with a plain comment' => ["/* {$old} */\n", []],
            'disabled with a plain comment without a space' => ["/*{$old}*/\n", []],
            'globstar line in a comment, which ends inside the glob' => ["/* {$live} */\n", []],
            'disabled over several lines' => ["/*\n{$old}\n{$old}\n*/\n", []],
            'comment that nobody closed' => ["{$live}\n/* {$old}\n", [$glob]],
            'live line after a comment' => ["/* {$old} */\n{$live}\n", [$glob]],
            'live line after a comment on the same line' => ["/* {$old} */ {$live}\n", [$glob]],
            'live line before a comment' => ["{$live}\n/* {$old} */\n", [$glob]],
            'live globstar line alone' => ["{$live}\n", [$glob]],
            'two live globstar lines' => ["{$live}\n@source \"../js/**/*.js\";\n", [$glob, '../js/**/*.js']],
            'live line after a single-quoted glob' => ["@import '../js/*.css';\n{$live}\n", [$glob]],
            'apostrophe inside a comment' => ["/* The module's old line: {$old} */\n{$live}\n", [$glob]],
            'quotation mark inside a comment' => ["/* A 12\" line: {$old} */\n{$live}\n", [$glob]],
        ];
    }

    /**
     * The control for the control. A globstar path contains `/*` and `*​/`, so a
     * naive block-comment strip silently truncates it - and the truncated glob
     * still matches SOMETHING, so the damage reads as a finding about the package
     * rather than about the stripper. This is what the predecessor test did.
     */
    public function testTheStripperDoesNotEatAGlobstarPath(): void
    {
        $specimen = '@source "../templates/**/*.phtml";';

        self::assertStringContainsString(
            '../templates/**/*.phtml',
            self::directives($specimen),
            'the comment stripper mangled a globstar path'
        );

        self::assertSame(
            '@source "../templates*.phtml";',
            (string) preg_replace('!/\*.*?\*/!s', '', $specimen),
            'the naive stripper no longer truncates the glob, so this control has stopped '
            . 'demonstrating anything and should be re-aimed or removed'
        );
    }

    public function testTheObserverIsRegisteredAndExists(): void
    {
        $events = self::packageRoot() . '/etc/frontend/events.xml';
        self::assertFileExists($events, 'nothing puts this module into the generator input');
        $xml = (string) file_get_contents($events);
        self::assertStringContainsString('hyva_config_generate_before', $xml, 'not observing Hyva\'s generator event');
        self::assertStringContainsString(
            'BlueFairy\\MegaMenuHyva\\Observer\\RegisterModuleForHyvaConfig',
            $xml,
            'events.xml does not name the registration observer'
        );
        self::assertFileExists(
            self::packageRoot() . '/Observer/RegisterModuleForHyvaConfig.php',
            'events.xml names an observer class that does not exist - which fails at runtime, not here'
        );
    }

    public function testComposerDeclaresPsr4SoTheObserverCanLoad(): void
    {
        $composer = json_decode((string) file_get_contents(self::packageRoot() . '/composer.json'), true);
        $psr4 = $composer['autoload']['psr-4'] ?? [];
        self::assertArrayHasKey(
            'BlueFairy\\MegaMenuHyva\\',
            $psr4,
            'composer.json declares no PSR-4 mapping, so the registration observer class cannot autoload'
        );
    }

    /**
     * The @source glob is a plain-text scan: a class name that only a script puts together is not in the
     * stylesheet. No template binds classes, so there is none to miss.
     */
    public function testNoTemplateBindsAClassTheScanCannotSee(): void
    {
        $bound = '/\s(?:x-bind)?:class="/';
        self::assertMatchesRegularExpression($bound, '<div :class="panelAlign">', 'the check must see a binding');
        foreach (self::shippedTemplates() as $template) {
            self::assertDoesNotMatchRegularExpression(
                $bound,
                (string) file_get_contents($template),
                basename($template) . ' binds a class: keep every name it can hold literal in the template, or add '
                . 'an @source inline(...) safelist to view/frontend/tailwind/module.css'
            );
        }
    }
}
