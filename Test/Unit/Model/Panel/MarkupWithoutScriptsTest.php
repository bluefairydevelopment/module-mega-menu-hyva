<?php

/**
 * Copyright © 2026 Blue Fairy Development. All rights reserved.
 */

declare(strict_types=1);

namespace BlueFairy\MegaMenuHyva\Test\Unit\Model\Panel;

use BlueFairy\MegaMenuHyva\Model\Panel\MarkupWithoutScripts;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * M2MAP-1251: markup of a Hyvä template, made readable for a DOMDocument.
 */
#[CoversClass(MarkupWithoutScripts::class)]
class MarkupWithoutScriptsTest extends TestCase
{
    /**
     * @return array<string, array{string, string}>
     */
    public static function markup(): array
    {
        return [
            'nothing' => ['', ''],
            'text' => ['a lamp', 'a lamp'],
            'plain attributes' => [
                '<a class="x" data-id=\'7\' HREF=/lamp>A</A>',
                '<a class="x" data-id="7" href="/lamp">A</a>',
            ],
            'an attribute without a value' => ['<p hidden>A</p>', '<p hidden="">A</p>'],
            'Alpine' => [
                '<i x-data="box()" x-defer="intersect" :class="{a: b}" @click.prevent="go" class="i">A</i>',
                '<i class="i">A</i>',
            ],
            'other names of Alpine and a form' => [
                '<i x-on:click="go" x-id="[1]">A</i><form target="_top">B</form>',
                '<i>A</i><div>B</div>',
            ],
            'a ">" in the value of one' => [
                '<i @click="a > b" :id="c => d" title="1 > 0">A</i>',
                '<i title="1 &gt; 0">A</i>',
            ],
            'a quote of the other kind in a value' => [
                '<i @click=\'a("b")\' title=\'19" lamp\'>A</i>',
                '<i title="19&quot; lamp">A</i>',
            ],
            'an event handler' => ['<img src="a.png" ONERROR="alert(1)" onload=alert(2)>', '<img src="a.png">'],
            'the first of two attributes counts' => ['<i class="a" class="b">A</i>', '<i class="a">A</i>'],
            'a line break in a tag' => ["<i\n  class=\"a\"\n  @click=\"b\"\n>A</i\n>", '<i class="a">A</i>'],
            'a value without quotes that ends with a slash' => ['<a href=/a/>A</a>', '<a href="/a/">A</a>'],
            'an equals sign without a value' => ['<i class= >A</i>', '<i class="">A</i>'],
            'an element closed at once' => ['<img src="a.png" /><br/>', '<img src="a.png"><br>'],
            'a form' => [
                '<form method="post" action="/add" enctype="x" novalidate class="card" data-sku="1">A</form>',
                '<div class="card" data-sku="1">A</div>',
            ],
            'a comment with a tag in it' => ['A<!-- <b>x</b> --->B<!-->C', 'ABC'],
            'a comment that does not end' => ['A<!-- <b>B</b>', 'A'],
            'other declarations' => ['<!DOCTYPE html>A<?php echo 1 ?>B</ x>C', 'ABC'],
            'a script with a tag in it' => ['A<script>if (a < b) { "<b>"; }</SCRIPT >B', 'AB'],
            'a script that does not end' => ['A<script>B', 'A'],
            'styles, fields and frames' => [
                '<style>i{}</style><textarea><b></textarea><iframe src="x"></iframe>A',
                'A',
            ],
            'an end tag without its script' => ['A</script>B', 'AB'],
            'a drawing' => ['A<svg viewBox="0 0 1 1"><g><path d="M0"/></g><svg><a/></svg>x</svg>B', 'AB'],
            'a drawing closed at once' => ['A<svg/>B', 'AB'],
            'an empty title in a drawing' => ['A<svg><title/><path/></svg>B', 'AB'],
            'an empty style in a drawing' => ['A<svg><style/></svg>B', 'AB'],
            'an empty script in a drawing in a formula' => ['A<math><svg><script/></svg></math>B', 'AB'],
            'a title in a drawing' => ['A<svg><title>x</title></svg>B', 'AB'],
            'a title after a drawing' => ['A<svg/><title><b></title>B<svg></svg><title/>C', 'AB'],
            'an end tag without its drawing' => ['A</svg>B<svg>x</svg>C', 'ABC'],
            'a template' => ['A<template x-if="a"><b>x</b></template>B', 'AB'],
            'a tag that does not end' => ['A<b>B</b><i class="x', 'A<b>B</b>'],
            'a "<" in a text' => ['5 < 6 <3', '5 &lt; 6 &lt;3'],
            'escaped text stays text' => ['&lt;b&gt; &amp;lt;i&amp;gt;', '&lt;b&gt; &amp;lt;i&amp;gt;'],
            'an escaped value stays a value' => [
                '<i title="&quot;&gt;&lt;b&gt;">A</i>',
                '<i title="&quot;&gt;&lt;b&gt;">A</i>',
            ],
            'letters of any language' => [
                '<b title="Küche">Lampe für €5 &uuml; 日本語 &check;</b>',
                '<b title="Küche">Lampe für €5 ü 日本語 ✓</b>',
            ],
        ];
    }

    #[DataProvider('markup')]
    public function testItKeepsPlainElementsAttributesAndText(string $html, string $expected): void
    {
        self::assertSame($expected, (new MarkupWithoutScripts())->of($html));
    }

    /** An address with a picture in it can be long, and PCRE has limits. */
    public function testALongValueIsRead(): void
    {
        $long = str_repeat('abcdefgh', 250000);

        self::assertTrue(
            (new MarkupWithoutScripts())->of('<img src="' . $long . '" @click="' . $long . '">')
                === '<img src="' . $long . '">',
            'a value of 2 million characters'
        );
    }
}
