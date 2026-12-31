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
 * removes them in the browser. What has nothing in it after that goes as well, such as the stars of a rating.
 */
class PlainProductCard
{
    /** A class that is "btn", and a class that begins with "swatch". */
    private const NEEDS_A_SCRIPT = '//*[self::button or self::input or self::select or self::textarea or self::label'
        . ' or self::fieldset or self::legend or self::datalist or self::output'
        . ' or @data-addto or @role="button"'
        . ' or (self::a and contains(concat(" ", normalize-space(@class), " "), " btn "))'
        . ' or contains(concat(" ", normalize-space(@class)), " swatch")]';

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
        foreach ([self::NEEDS_A_SCRIPT, self::NAMES_AN_ID] as $path) {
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
                    $html .= (string) $document->saveHTML($node);
                }
            }
        }

        return $html;
    }

    /**
     * Take the empty elements out of this one, and say whether it is empty then.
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
                $node->removeChild($child);
            } elseif ($child instanceof \DOMElement || preg_match('/[^\s\x{A0}]/u', (string) $child->nodeValue) === 1) {
                $isEmpty = false;
            }
        }

        return $isEmpty;
    }
}
