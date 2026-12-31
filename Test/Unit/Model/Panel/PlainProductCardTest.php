<?php

/**
 * Copyright © 2026 Blue Fairy Development. All rights reserved.
 */

declare(strict_types=1);

namespace BlueFairy\MegaMenuHyva\Test\Unit\Model\Panel;

use BlueFairy\MegaMenuHyva\Model\Panel\MarkupWithoutScripts;
use BlueFairy\MegaMenuHyva\Model\Panel\PlainProductCard;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * M2MAP-1251: what a panel shows of the product card of a Hyvä theme.
 */
#[CoversClass(PlainProductCard::class)]
#[UsesClass(MarkupWithoutScripts::class)]
class PlainProductCardTest extends TestCase
{
    /** As Hyvä's item.phtml prints it, shortened: all parts that it can have. */
    private const CARD = <<<'HTML'
        <form method="post" action="https://shop.test/checkout/cart/add/" class="item product-item card" data-sku="L-1">
            <input name="form_key" type="hidden" value="abc">
            <input type="hidden" name="product" value="7">
            <a href="https://shop.test/lamp.html?a=1&amp;b=2" title="%1$s" class="product-item-photo" tabindex="-1">
                <img src="/media/lamp.jpg" width="240" height="300" alt="%1$s" loading="lazy"
                    x-data="initProductItemImage" @update-gallery-7.window="updateImage">
            </a>
            <div class="product-info">
                <div class="mt-2"><a class="product-item-link" href="https://shop.test/lamp.html">%1$s</a></div>
                <div class="py-1 mx-auto">
                    <div role="img" class="rating-summary" aria-label="4 out of 5 stars">
                        <svg class="fill-current" viewBox="0 0 24 24"><path d="M0"/></svg><span><svg/></span>
                    </div>
                </div>
                <div class="swatch-attribute" x-data="initSwatches"><fieldset><legend>Color</legend>
                    <label for="red"><input type="radio" id="red"> Red</label></fieldset><p>1 color</p></div>
                <span class="sr-only">The price depends on the options</span>
                <div class="pt-1" x-data="initPriceBox()" x-defer="intersect"
                    @update-prices-7.window="updatePrice($event.detail);">
                    <span class="price-container" id="product-price-7" x-id="['a']" :id="$id('a')">
                        <span class="price">€10,00</span></span>
                </div>
                <div class="mt-auto">
                    <a href="/lamp.html" class="btn btn-primary"><svg></svg><span>Configure</span></a>
                    <button class="btn" data-addto="cart"><span>Add to Cart</span></button>
                    <div class="flex"><button type="button" data-addto="wishlist"><svg></svg></button></div>
                    <span data-addto="quote">Add to Quote</span>
                </div>
            </div>
        </form>
        HTML;

    private function plain(string $html): ?string
    {
        return (new PlainProductCard(new MarkupWithoutScripts()))->of($html);
    }

    private static function oneLine(?string $html): string
    {
        self::assertNotNull($html, 'the card was not read');

        return trim((string) preg_replace(['/\s+/', '/ ?(<[^>]+>) ?/'], [' ', '$1'], $html));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function names(): array
    {
        return [
            'plain' => ['Desk lamp'],
            'umlauts' => ['Lampe für die Küche'],
            'a euro sign' => ['Lamp under €5'],
            'an ampersand' => ['Nuts &amp; bolts'],
            'quotes' => ['19&quot; lamp, the &quot;big&quot; one'],
            'Japanese' => ['日本のランプ'],
            'text that looks like markup' => ['Lamp &lt;b&gt;new&lt;/b&gt;'],
        ];
    }

    #[DataProvider('names')]
    public function testThePictureTheNameThePriceAndTheLinksStay(string $name): void
    {
        $plain = $this->plain(sprintf(self::CARD, $name));

        // In a text a quote needs no escaping, in an attribute it does.
        $text = str_replace('&quot;', '"', $name);
        self::assertSame(
            '<div class="item product-item card" data-sku="L-1">'
            . '<a href="https://shop.test/lamp.html?a=1&amp;b=2" title="' . $name . '"'
            . ' class="product-item-photo" tabindex="-1">'
            . '<img src="/media/lamp.jpg" width="240" height="300" alt="' . $name . '" loading="lazy"></a>'
            . '<div class="product-info"><div class="mt-2">'
            . '<a class="product-item-link" href="https://shop.test/lamp.html">' . $text . '</a></div>'
            . '<span class="sr-only">The price depends on the options</span>'
            . '<div class="pt-1"><span class="price-container"><span class="price">€10,00</span></span></div>'
            . '</div></div>',
            self::oneLine($plain === null ? null : self::sameQuotes($plain, $name))
        );
    }

    /**
     * The versions of libxml write a value differently, and mean the same: one with a double quote in it in single
     * quotes, or a "<" in it as it is.
     */
    private static function sameQuotes(string $html, string $name): string
    {
        $value = html_entity_decode($name);

        return str_replace(
            [
                "='" . str_replace('&quot;', '"', $name) . "'",
                "='" . $value . "'",
                // In double quotes, a double quote would end the value.
                str_contains($value, '"') ? "\0" : '="' . $value . '"',
            ],
            '="' . $name . '"',
            $html
        );
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function parts(): array
    {
        return [
            'nothing' => [" \n", ''],
            'nothing that can be shown' => ['<div><button>Buy</button></div>', ''],
            'a rating in words' => [
                '<div class="rating"><svg></svg><span>4 of 5</span></div>',
                '<div class="rating"><span>4 of 5</span></div>',
            ],
            'a box with a space that does not break' => ['<p>A</p><p>&nbsp;</p>', '<p>A</p>'],
            'a picture in a box' => ['<p><b><img src="a.png"></b></p>', '<p><b><img src="a.png"></b></p>'],
            'a background picture' => [
                '<i style="background:url(a.png)"></i><i style="color:red"></i>',
                '<i style="background:url(a.png)"></i>',
            ],
            'an id and what names it' => [
                '<p id="a" aria-labelledby="b" aria-label="c">A</p>',
                '<p aria-label="c">A</p>',
            ],
            'a link that is no button' => [
                '<a class="btn-link" href="/a">A</a>',
                '<a class="btn-link" href="/a">A</a>',
            ],
            'something that acts as a button' => ['<p>A<span role="button">B</span></p>', '<p>A</p>'],
            'one end tag too many' => ['<p>A</p></div><p>B</p>', '<p>A</p><p>B</p>'],
            'an element that does not end' => ['<p>A<b>B', '<p>A<b>B</b></p>'],
            'an element HTML 4 does not know' => ['<article><p>A</p></article>', '<article><p>A</p></article>'],
        ];
    }

    #[DataProvider('parts')]
    public function testWhatStaysOfAPart(string $html, string $expected): void
    {
        self::assertSame($expected, self::oneLine($this->plain($html)));
    }

    public function testACardThatIsNoTextIsNotShown(): void
    {
        self::assertNull($this->plain("<p>caf\xE9</p>"));
        self::assertNotNull($this->plain('<p>café</p>'), 'control');
    }

    /** Magento and other modules read libxml's errors too. */
    public function testItLeavesTheErrorsOfLibxmlAsTheyWere(): void
    {
        $before = libxml_use_internal_errors(false);
        try {
            $this->plain('<article>A</article></b>');

            self::assertFalse(libxml_use_internal_errors(false));
            self::assertSame([], libxml_get_errors());
        } finally {
            libxml_use_internal_errors($before);
        }
    }
}
