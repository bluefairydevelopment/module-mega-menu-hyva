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
            // The next three are names that libxml can write as they are between the quotes of a value, where what
            // reads the panel later finds a comment, an element of Page Builder or a style in them.
            'an HTML element in a comment' => [
                'a&lt;!--&lt;div data-content-type=&quot;html&quot;&gt;&amp;#39;&amp;gt;&amp;lt;b x-data'
                . ' x-init=alert(1)&amp;gt;&lt;/div&gt;--&gt;',
            ],
            'the start of a style in a comment' => ['a&quot;&lt;!--&lt;style&gt;--&gt;'],
            'the end of a style in a comment' => [
                "b&lt;!--&lt;/style&gt;'&gt;&lt;b x-data x-init=alert(1)&gt;--&gt;",
            ],
        ];
    }

    #[DataProvider('names')]
    public function testThePictureTheNameThePriceAndTheLinksStay(string $name): void
    {
        $plain = $this->plain(sprintf(self::CARD, $name));

        self::assertSame(
            '<div class="item product-item card" data-sku="L-1">'
            . '<a href="https://shop.test/lamp.html?a=1&amp;b=2" title="' . $name . '"'
            . ' class="product-item-photo" tabindex="-1">'
            . '<img src="/media/lamp.jpg" width="240" height="300" alt="' . $name . '" loading="lazy"></a>'
            . '<div class="product-info"><div class="mt-2">'
            . '<a class="product-item-link" href="https://shop.test/lamp.html">' . $name . '</a></div>'
            . '<span class="sr-only">The price depends on the options</span>'
            . '<div class="pt-1"><span class="price-container"><span class="price">€10,00</span></span></div>'
            . '</div></div>',
            self::oneLine($plain),
            'libxml ' . LIBXML_DOTTED_VERSION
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
            'a picture that a script would load' => [
                '<p>A<img :src="url" alt="a"><img src="" alt="b"><img src=" "><source><img srcset="b.png 2x"></p>',
                '<p>A<img srcset="b.png 2x"></p>',
            ],
            // A reader of HTML 4 takes what follows an element without an end tag that it does not know for its content.
            'a picture with a source' => [
                '<p><picture><source srcset="a.webp"><img src="a.jpg"></picture><b>A</b></p>',
                '<p><picture><source srcset="a.webp"><img src="a.jpg"></picture><b>A</b></p>',
            ],
            'a picture with two sources' => [
                '<picture><source srcset="a.avif"><source srcset="a.webp"><img src="a.jpg"></picture>',
                '<picture><source srcset="a.avif"><source srcset="a.webp"><img src="a.jpg"></picture>',
            ],
            'a picture with a source that a script would load' => [
                '<picture><source :srcset="url"><img src="a.jpg"></picture>',
                '<picture><img src="a.jpg"></picture>',
            ],
            'a name with places to break it' => [
                '<p>Reise<wbr>taschen<wbr>gurt<b>neu</b></p>',
                '<p>Reise<wbr>taschen<wbr>gurt<b>neu</b></p>',
            ],
            'a film with a text beside its track' => [
                '<video src="a.mp4"><track src="a.vtt">A<b>B</b></video>',
                '<video src="a.mp4"><track src="a.vtt">A<b>B</b></video>',
            ],
            'a text after an embedded file' => ['<p>A<embed src="a.pdf">B<b>C</b></p>', '<p>AB<b>C</b></p>'],
            'what is hidden until its script runs' => [
                '<p>A<b x-show="open" x-cloak>B</b><i X-CLOAK="">C</i></p>',
                '<p>A</p>',
            ],
            'what a script can hide' => ['<p>A<b x-show="open">B</b></p>', '<p>A<b>B</b></p>'],
            'a price behind a button' => [
                '<div class="price-box"><span class="map-old-price old-price">$15.00</span>'
                . '<span class="map-fallback-price hidden">$15.00</span>'
                . '<button data-msrp-data="{&quot;realPrice&quot;:&quot;$10.00&quot;}">Click for price</button></div>'
                . '<p>A</p>',
                '<p>A</p>',
            ],
            // As a theme before Hyvä 1.4.11 or 1.5.3, or a child theme with an old copy, may print it. Assumed: the same
            // classes as today, and a button without data-msrp-data.
            'a price behind a button of an older theme' => [
                '<div class="price-box"><span class="map-old-price old-price">$15.00</span>'
                . '<span class="map-fallback-price hidden">$15.00</span>'
                . '<button type="button" x-data="initMsrp()" @click="open">Click for price</button></div><p>A</p>',
                '<p>A</p>',
            ],
            'a price with a button that explains it' => [
                '<p><span class="map-old-price">$15.00</span><b>See price in cart.</b>'
                . '<button data-msrp-data="{&quot;type&quot;:&quot;help&quot;}">What is this?</button></p>',
                '<p><span class="map-old-price">$15.00</span><b>See price in cart.</b></p>',
            ],
            'a price beside a button of the cart' => [
                '<p><span class="map-old-price">$15.00</span><button data-addto="cart">Add to Cart</button></p>',
                '<p><span class="map-old-price">$15.00</span></p>',
            ],
            'an element with nothing but a space' => ['<p>Lamp<span> </span>XL</p>', '<p>Lamp XL</p>'],
            'an element with a space that does not break' => ['<p>Lamp<b><i>&nbsp;</i></b>XL</p>', '<p>Lamp XL</p>'],
            'an element with nothing, not even a space' => ['<p>Lamp<span></span>XL</p>', '<p>LampXL</p>'],
            'a space between two parts' => ['Lamp<span> </span>XL', 'Lamp XL'],
            'a price with a text in the place of the button' => [
                '<p><span class="map-old-price">$15.00</span><b>See price before order confirmation.</b></p>',
                '<p><span class="map-old-price">$15.00</span><b>See price before order confirmation.</b></p>',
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
            foreach ([false, true] as $internal) {
                libxml_use_internal_errors($internal);
                $this->plain('<article>A</article></b>');

                self::assertSame($internal, libxml_use_internal_errors($internal), 'the setting has changed');
                self::assertSame([], libxml_get_errors(), 'errors of the card are left for others');
            }
            (new \DOMDocument())->loadHTML('<article>A</article></b>');
            self::assertNotSame([], libxml_get_errors(), 'control: this markup has no errors to leave');
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($before);
        }
    }
}
