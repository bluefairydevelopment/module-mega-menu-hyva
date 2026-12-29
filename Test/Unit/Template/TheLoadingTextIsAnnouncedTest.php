<?php

/**
 * Copyright © 2026 Blue Fairy Development. All rights reserved.
 */

declare(strict_types=1);

namespace BlueFairy\MegaMenuHyva\Test\Unit\Template;

use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;

/**
 * A screen reader announces the text of a role="status" element that is on the page from the start and is not hidden
 * from it. Test/Node checks when the text is there.
 */
#[CoversNothing]
class TheLoadingTextIsAnnouncedTest extends TestCase
{
    public function testTheLoadingTextIsAStatusOutsideTheHiddenPlaceholder(): void
    {
        $file = __DIR__ . '/../../../view/frontend/templates/html/header/menu/desktop.phtml';
        self::assertFileExists($file);
        $markup = explode("\n<script>", (string) file_get_contents($file))[0];

        self::assertStringContainsString(
            'data-loading-text="<?= $escaper->escapeHtmlAttr(__(\'Loading menu content\')) ?>"',
            $markup
        );
        $status = '<p class="sr-only" role="status" x-text="loadingMessage"></p>';
        self::assertSame(1, substr_count($markup, $status), 'the menu has no one status text');
        $before = explode($status, $markup)[0];
        self::assertSame(
            substr_count($before, '<template'),
            substr_count($before, '</template>'),
            'the status text arrives with its element, and is then not announced'
        );
        self::assertSame(1, substr_count($markup, 'Loading menu content'), 'the text is also in the hidden placeholder');
    }
}
