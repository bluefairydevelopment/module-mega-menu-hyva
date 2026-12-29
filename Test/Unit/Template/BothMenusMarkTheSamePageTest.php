<?php

/**
 * Copyright © 2026 Blue Fairy Development. All rights reserved.
 */

declare(strict_types=1);

namespace BlueFairy\MegaMenuHyva\Test\Unit\Template;

use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;

/**
 * The desktop and the phone menu follow one rule for the link of the open page. Each template has its own copy, as
 * each is a script of its own; Test/Node runs them.
 */
#[CoversNothing]
class BothMenusMarkTheSamePageTest extends TestCase
{
    private function rule(string $menu): string
    {
        $file = __DIR__ . '/../../../view/frontend/templates/html/header/menu/' . $menu . '.phtml';
        self::assertFileExists($file);
        $found = preg_match('/^ {12}isCurrentUrl\(url\) \{\n.*?^ {12}\},\n/ms', (string) file_get_contents($file), $rule);
        self::assertSame(1, $found, $menu . '.phtml has no rule for the open page');

        return $rule[0] ?? '';
    }

    public function testTheDesktopAndThePhoneMenuHaveTheSameRule(): void
    {
        $desktop = $this->rule('desktop');

        self::assertStringContainsString("own === ''", $desktop, 'a link with a query of its own is always marked');
        self::assertSame($desktop, $this->rule('mobile'));
    }
}
