<?php

/**
 * Copyright © 2026 Blue Fairy Development. All rights reserved.
 */

declare(strict_types=1);

namespace BlueFairy\MegaMenuHyva\Test\Unit\Template;

use BlueFairy\MegaMenu\Model\Panel\StoredBlock;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;

/**
 * M2MAP-1339: the core module names the styles of Page Builder in its answer, and the menu keeps the ones with that
 * name. Two packages have to agree on it.
 */
#[CoversNothing]
class TheMenuKnowsTheStylesOfPageBuilderTest extends TestCase
{
    public function testTheMenuKeepsTheStylesThatTheCoreModuleNames(): void
    {
        $answer = (new StoredBlock())->withNamedStyles('<style>#html-body [data-pb-style=A1]{color:red}</style>');
        self::assertSame(1, preg_match('/^<style ([\w-]+)>#html-body /', $answer, $name), $answer);

        $menu = (string) file_get_contents(
            dirname(__DIR__, 3) . '/view/frontend/templates/html/header/menu/desktop.phtml'
        );
        self::assertStringContainsString("el.hasAttribute('" . $name[1] . "')", $menu);
    }
}
