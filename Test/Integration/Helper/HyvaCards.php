<?php

/**
 * Copyright © 2026 Blue Fairy Development. All rights reserved.
 */

declare(strict_types=1);

namespace BlueFairy\MegaMenuHyva\Test\Integration\Helper;

use PHPUnit\Framework\Assert;

/**
 * M2MAP-1251: the product cards of a Hyvä theme in a piece of HTML.
 *
 * A card has the classes "product-item" and "card". Luma's list items have the first only, so nothing of Luma's passes
 * for one.
 */
class HyvaCards
{
    private const CARD = '//*[contains(concat(" ", normalize-space(@class), " "), " product-item ")'
        . ' and contains(concat(" ", normalize-space(@class), " "), " card ")]';

    /** What has to be clicked, needs a script, or is not shown in a panel. */
    private const DEAD = 'self::form or self::button or self::input or self::select or self::textarea or self::label'
        . ' or self::fieldset or self::script or self::style or self::template or self::svg or @data-addto'
        . ' or contains(concat(" ", normalize-space(@class), " "), " btn ")'
        . ' or contains(@class, "swatch") or contains(@class, "rating") or @id';

    /** @var array<string, \DOMElement> name of the product => its card */
    private array $cards = [];

    private readonly \DOMXPath $xpath;

    public function __construct(private readonly string $html)
    {
        $document = new \DOMDocument();
        $before = libxml_use_internal_errors(true);
        $document->loadHTML('<meta http-equiv="Content-Type" content="text/html; charset=utf-8"><div>' . $html . '</div>');
        libxml_clear_errors();
        libxml_use_internal_errors($before);
        $this->xpath = new \DOMXPath($document);
        foreach ($this->xpath->query(self::CARD) as $card) {
            $link = $this->xpath->query('.//a[contains(@class, "product-item-link")]', $card)->item(0);
            $this->cards[self::textOf($link)] = $card;
        }
    }

    /**
     * @return string[] the names of the products, in the order of the cards
     */
    public function names(): array
    {
        return array_keys($this->cards);
    }

    /** What a shopper reads on the card, on one line. */
    public function text(string $name): string
    {
        return self::textOf($this->card($name));
    }

    /** The first price on the card: what the shopper pays. A higher regular price stands after it. */
    public function price(string $name): string
    {
        preg_match('/[$€]\d+\.\d\d/u', $this->text($name), $price);

        return $price[0] ?? 'no price';
    }

    public function link(string $name): string
    {
        return $this->attribute('string(.//a[contains(@class, "product-item-link")]/@href)', $name);
    }

    public function picture(string $name): string
    {
        return $this->attribute('string(.//a[contains(@class, "product-item-photo")]//img/@src)', $name);
    }

    /** The card as it is in the answer. */
    public function markup(string $name): string
    {
        $card = $this->card($name);

        return (string) $card->ownerDocument->saveHTML($card);
    }

    /** Every card holds only what works in a panel, and no box is empty. */
    public function assertNothingDead(): void
    {
        Assert::assertNotSame([], $this->cards, 'there is no card');
        foreach ($this->cards as $name => $card) {
            Assert::assertSame(
                [],
                $this->elements('descendant-or-self::*[' . self::DEAD . ']', $card),
                $name . ': does not work in a panel'
            );
            Assert::assertSame(
                [],
                $this->elements('descendant-or-self::*[not(self::img or self::br) and not(.//img)'
                    . ' and normalize-space() = ""]', $card),
                $name . ': an empty box'
            );
        }
        // A DOMDocument drops these names, so the text itself is searched.
        preg_match_all('/<[a-z][^>]*?\s((?:x-|@|:|on)[a-z][\w.:-]*)/i', $this->html, $found);
        Assert::assertSame([], $found[1], 'attributes for a script that is not on the page');
    }

    /**
     * @return string[]
     */
    private function elements(string $path, \DOMElement $card): array
    {
        $found = [];
        foreach ($this->xpath->query($path, $card) as $element) {
            $found[] = $element->nodeName . '.' . $element->getAttribute('class');
        }

        return $found;
    }

    private function attribute(string $path, string $name): string
    {
        return (string) $this->xpath->evaluate($path, $this->card($name));
    }

    private function card(string $name): \DOMElement
    {
        Assert::assertContains($name, $this->names(), 'its card is not there');

        return $this->cards[$name];
    }

    private static function textOf(?\DOMNode $node): string
    {
        return trim((string) preg_replace('/[\s\x{A0}]+/u', ' ', (string) $node?->textContent));
    }
}
