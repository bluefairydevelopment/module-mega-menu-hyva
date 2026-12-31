<?php

/**
 * Copyright © 2026 Blue Fairy Development. All rights reserved.
 */

declare(strict_types=1);

namespace BlueFairy\MegaMenuHyva\Model\Panel;

/**
 * The product card of a Hyvä theme as a menu panel can show it: picture, name, price, links and other plain content.
 *
 * A panel comes from GraphQL into a page that need not have the scripts of a product list. So everything that needs one
 * is taken out: buttons, fields, swatches and Alpine's attributes. SVG drawings are left out too, because the menu
 * removes them in the browser. So is what a shopper would not see without its script, and a price that is behind a
 * button. What has nothing in it after that goes as well.
 *
 * The card is written here and not by DOMDocument, which can leave a "<" in the value of an attribute as it is and put
 * the value in single quotes. A product's name could then look like a tag to whatever reads the panel later.
 */
class PlainProductCard
{
    /** A class that is "btn", and a class that begins with "swatch". */
    private const NEEDS_A_SCRIPT = '//*[self::button or self::input or self::select or self::textarea or self::label'
        . ' or self::fieldset or self::legend or self::datalist or self::output'
        . ' or @data-addto or @role="button"'
        . ' or (self::a and contains(concat(" ", normalize-space(@class), " "), " btn "))'
        . ' or contains(concat(" ", normalize-space(@class)), " swatch")]';

    /** Hidden until its script runs, or a picture whose address a script would set. */
    private const NEVER_SEEN = '//*[@' . MarkupWithoutScripts::HIDDEN . ']'
        . ' | //*[(self::img or self::source) and not(normalize-space(@src)) and not(normalize-space(@srcset))]';

    /**
     * What stands beside the button that shows a price below the minimum advertised one. Without the button the higher
     * price would stand there alone, struck through. Another button of this kind only explains such a price: it says so
     * in data-msrp-data. Hyvä's themes before 1.4.11 and 1.5.3, and a child theme with an old copy of the template, do
     * not have that attribute, so there any button beside the price counts but one of the cart or a list. Their classes
     * are assumed to be the same.
     */
    private const PRICE_BEHIND_A_BUTTON = '//*[(@data-msrp-data or self::button) and not(@data-addto)'
        . ' and not(contains(@data-msrp-data, \'"type":"help"\'))]'
        . '/../*[contains(concat(" ", normalize-space(@class), " "), " map-old-price ")'
        . ' or contains(concat(" ", normalize-space(@class), " "), " map-fallback-price ")]';

    /** The same product can be in several panels of a page, and an id may be there only once. */
    private const NAMES_AN_ID = '//@id | //@for | //@aria-labelledby | //@aria-describedby | //@aria-controls'
        . ' | //@aria-owns | //@aria-details | //@aria-flowto | //@aria-activedescendant | //@aria-errormessage';

    /** Something to see or to keep although there is no text in it. */
    private const NEVER_EMPTY = [
        'audio',
        'br',
        'canvas',
        'col',
        'hr',
        'img',
        'source',
        'td',
        'th',
        'track',
        'video',
        'wbr',
    ];

    /** Elements without an end tag. */
    private const VOID = [
        'area',
        'base',
        'br',
        'col',
        'embed',
        'hr',
        'img',
        'input',
        'link',
        'meta',
        'param',
        'source',
        'track',
        'wbr',
    ];

    /**
     * @param MarkupWithoutScripts $markup
     */
    public function __construct(private readonly MarkupWithoutScripts $markup)
    {
    }

    /**
     * The card without what does not work in a panel.
     *
     * @param string $html the card as the theme renders it
     * @return string|null null when it cannot be read: then nobody knows what is in it, and it should not be shown
     */
    public function of(string $html): ?string
    {
        if (trim($html) === '') {
            return '';
        }
        if (preg_match('//u', $html) !== 1) {
            return null;
        }
        $body = $this->read($this->markup->of(str_replace("\0", '', $html)));
        if ($body === null) {
            return null;
        }
        $xpath = new \DOMXPath($body);
        $this->liftContentOut($xpath->query('//' . implode(' | //', self::VOID)) ?: []);
        // The price first: it is found by its button.
        $paths = [self::PRICE_BEHIND_A_BUTTON, self::NEEDS_A_SCRIPT, self::NEVER_SEEN, self::NAMES_AN_ID];
        foreach ($paths as $path) {
            $this->remove($xpath->query($path) ?: []);
        }

        return $this->write($body);
    }

    /**
     * Read the markup into a document, inside one element of our own.
     *
     * @param string $markup
     * @return \DOMDocument|null
     */
    private function read(string $markup): ?\DOMDocument
    {
        $document = new \DOMDocument();
        $before = libxml_use_internal_errors(true);
        try {
            $isRead = $document->loadHTML(
                '<html><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"></head><body><div>'
                    . $markup . '</div></body></html>',
                LIBXML_NONET
            );
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($before);
        }

        return $isRead && $document->getElementsByTagName('body')->length === 1 ? $document : null;
    }

    /**
     * Put what is in an element without an end tag behind it, in the same order.
     *
     * DOMDocument reads by the rules of HTML 4. It does not know that <source>, <track> and <wbr> have no end, and takes
     * what follows for their content: the picture after a <source>, or the rest of a name after a <wbr>.
     *
     * @param iterable<\DOMNode|\DOMNameSpaceNode> $elements
     * @return void
     */
    private function liftContentOut(iterable $elements): void
    {
        foreach ($elements as $element) {
            if (!$element instanceof \DOMElement) {
                continue;
            }
            $next = $element->nextSibling;
            foreach (iterator_to_array($element->childNodes) as $child) {
                $element->parentNode?->insertBefore($child, $next);
            }
        }
    }

    /**
     * Take elements or attributes out.
     *
     * @param iterable<\DOMNode|\DOMNameSpaceNode> $nodes
     * @return void
     */
    private function remove(iterable $nodes): void
    {
        foreach ($nodes as $node) {
            if ($node instanceof \DOMAttr) {
                $node->ownerElement?->removeAttributeNode($node);
            } elseif ($node instanceof \DOMElement) {
                $node->parentNode?->removeChild($node);
            }
        }
    }

    /**
     * The markup in the document, without empty elements.
     *
     * @param \DOMDocument $document
     * @return string
     */
    private function write(\DOMDocument $document): string
    {
        $html = '';
        $body = $document->getElementsByTagName('body')->item(0);
        // One end tag too many in the card ends our own element, and the rest stands beside it.
        foreach (iterator_to_array($body?->childNodes ?? []) as $place => $part) {
            foreach ($place === 0 ? iterator_to_array($part->childNodes) : [$part] as $node) {
                if (!$this->prune($node)) {
                    $html .= $this->markupOf($node);
                } elseif ($node->textContent !== '') {
                    $html .= ' ';
                }
            }
        }

        return trim($html);
    }

    /**
     * One element with everything in it, or one text.
     *
     * @param \DOMNode $node
     * @return string
     */
    private function markupOf(\DOMNode $node): string
    {
        if ($node instanceof \DOMText) {
            return $this->escaped((string) $node->nodeValue);
        }
        if (!$node instanceof \DOMElement) {
            return '';
        }
        $html = '<' . $node->nodeName;
        foreach ($node->attributes as $attribute) {
            $html .= ' ' . $attribute->nodeName . '="' . $this->escaped((string) $attribute->nodeValue) . '"';
        }
        $html .= '>';
        if (in_array($node->nodeName, self::VOID, true)) {
            return $html;
        }
        foreach ($node->childNodes as $child) {
            $html .= $this->markupOf($child);
        }

        return $html . '</' . $node->nodeName . '>';
    }

    /**
     * A text in which nothing can be taken for a tag or for the end of a value.
     *
     * @param string $text
     * @return string
     */
    private function escaped(string $text): string
    {
        return strtr($text, ['&' => '&amp;', '<' => '&lt;', '>' => '&gt;', '"' => '&quot;']);
    }

    /**
     * Take the empty elements out of this one, and say whether it is empty then. A space stays where one was, because
     * it can stand between two words.
     *
     * @param \DOMNode $node
     * @return bool
     */
    private function prune(\DOMNode $node): bool
    {
        if (!$node instanceof \DOMElement) {
            return false;
        }
        $isEmpty = !in_array($node->nodeName, self::NEVER_EMPTY, true)
            && !str_contains($node->getAttribute('style'), 'url(');
        foreach (iterator_to_array($node->childNodes) as $child) {
            if ($this->prune($child)) {
                if ($child->textContent !== '') {
                    $node->insertBefore(new \DOMText(' '), $child);
                }
                $node->removeChild($child);
            } elseif ($child instanceof \DOMElement || preg_match('/[^\s\x{A0}]/u', (string) $child->nodeValue) === 1) {
                $isEmpty = false;
            }
        }

        return $isEmpty;
    }
}
