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

    /** @var array<int, array{string, \DOMElement}> the name of each product and its card */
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
            $this->cards[] = [self::textOf($link), $card];
        }
    }

    /**
     * @return string[] the names of the products, in the order of the cards; one that is there twice comes twice
     */
    public function names(): array
    {
        return array_column($this->cards, 0);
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

    /** Every card holds only what works in a panel, and nothing around the cards needs a script. */
    public function assertNothingDead(): void
    {
        $this->assertNothingDeadInTheCards();
        Assert::assertSame([], $this->attributesForScripts(), 'attributes for a script that is not on the page');
    }

    /**
     * The names of the attributes in the whole answer that only a script reads. A DOMDocument drops some of them, so
     * the text itself is read, with the values of the attributes left out: a text can say "@home".
     *
     * @return string[]
     */
    public function attributesForScripts(): array
    {
        preg_match_all('~<[a-z][^\s>/]*+((?:[^"\'>]++|"[^"]*+"|\'[^\']*+\')*+)>~i', $this->html, $tags);
        $names = [];
        foreach ($tags[1] as $attributes) {
            $attributes = (string) preg_replace('~"[^"]*+"|\'[^\']*+\'~', '""', $attributes);
            preg_match_all('~(?<![^\s"/])(?:x-|@|:|on)[a-z][\w.:-]*~i', $attributes, $found);
            array_push($names, ...$found[0]);
        }

        return $names;
    }

    /** Every card holds only what works in a panel, and no box in it is empty. */
    public function assertNothingDeadInTheCards(): void
    {
        Assert::assertNotSame([], $this->cards, 'there is no card');
        foreach ($this->cards as [$name, $card]) {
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
        $cards = array_values(array_filter($this->cards, static fn (array $card): bool => $card[0] === $name));
        Assert::assertCount(1, $cards, $name . ': there must be one card');

        return $cards[0][1];
    }

    private static function textOf(?\DOMNode $node): string
    {
        return trim((string) preg_replace('/[\s\x{A0}]+/u', ' ', (string) $node?->textContent));
    }
}
