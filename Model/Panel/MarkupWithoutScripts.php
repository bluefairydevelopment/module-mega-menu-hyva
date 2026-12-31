<?php

/**
 * Copyright © 2026 Blue Fairy Development. All rights reserved.
 */

declare(strict_types=1);

namespace BlueFairy\MegaMenuHyva\Model\Panel;

/**
 * Markup of a Hyvä template without what belongs to a script, so that a DOMDocument can read it.
 *
 * Alpine's attributes have names such as "@click.prevent" and ":class". DOMDocument does not know them, and a ">" in
 * the value of one ends the tag for it. So the tags are read here first, with the rules by which a browser finds their
 * ends, and written again with plain attributes only.
 *
 * Left out are attributes that begin with "@", ":", "x-" or "on", comments, scripts, styles, drawings (SVG),
 * templates, and elements whose content is not markup. A form becomes a plain element with the same classes and data
 * attributes. Text stays text: "&lt;b&gt;" is never turned into a tag. An element with "x-cloak" is hidden until its
 * script runs: it gets an attribute that says so ({@see self::HIDDEN}).
 */
class MarkupWithoutScripts
{
    /** On an element that a shopper does not see without its script. */
    public const HIDDEN = 'data-megamenu-hidden';

    /** The content of these is no markup, so a browser looks for nothing but their end tag. */
    private const RAW = ['script', 'style', 'textarea', 'title', 'xmp', 'iframe', 'noembed', 'noframes', 'noscript'];

    /** These are left out with everything in them. */
    private const WHOLE = [...self::DRAWINGS, 'template'];

    /** In these every element can be closed at once, and a <title> or a <style> is an element like others. */
    private const DRAWINGS = ['svg', 'math'];

    /** What only a form can have. */
    private const FORM_ATTRIBUTES = [
        'accept-charset',
        'action',
        'autocomplete',
        'enctype',
        'method',
        'name',
        'novalidate',
        'target',
    ];

    private const TAG_NAME = '~\G</?([a-z][a-z0-9:-]*+)(?=[ \t\n\r\f/>])~i';

    /** The end of the tag, or the next attribute with its value: in quotes of either kind, or without. */
    private const ATTRIBUTE = '~\G[ \t\n\r\f/]*+(?:(>)|([^ \t\n\r\f/>][^ \t\n\r\f/>=]*+)'
        . '(?:[ \t\n\r\f]*+=[ \t\n\r\f]*+(?|"([^"]*+)"|\'([^\']*+)\'|([^ \t\n\r\f>"\'][^ \t\n\r\f>]*+)))?)~';

    private const PLAIN_ATTRIBUTE = '~^(?!x-|on)[a-z_][a-z0-9_.-]*+\z~';

    /**
     * The markup with plain elements and attributes only.
     *
     * @param string $html valid UTF-8
     * @return string
     */
    public function of(string $html): string
    {
        $plain = '';
        $inside = 0;
        foreach ($this->pieces($html) as [$kind, $value, $attributes, $isClosed]) {
            if ($kind !== 'text' && in_array($value, self::WHOLE, true)) {
                $inside = $kind === 'end' ? max(0, $inside - 1) : $inside + ($isClosed ? 0 : 1);
                continue;
            }
            if ($inside > 0) {
                continue;
            }
            $plain .= match ($kind) {
                'text' => $this->escaped($value),
                'end' => '</' . ($value === 'form' ? 'div' : $value) . '>',
                default => $this->startTag($value, $attributes),
            };
        }

        return $plain;
    }

    /**
     * Texts and tags, in their order.
     *
     * @param string $html
     * @return \Generator<int, array{string, string, array<string, string>, bool}> "text", "start" or "end"; the text or
     *     the name of the element; its attributes; whether it is closed at once, as in <svg/>
     */
    private function pieces(string $html): \Generator
    {
        $length = strlen($html);
        $drawings = 0;
        for ($at = 0; $at < $length;) {
            $text = strcspn($html, '<', $at);
            if ($text > 0) {
                yield ['text', substr($html, $at, $text), [], false];
                $at += $text;
                continue;
            }
            if (preg_match(self::TAG_NAME, $html, $tag, 0, $at) !== 1) {
                $end = $this->endOfNoTag($html, $at);
                if ($end === $at) {
                    // A "<" in a text, as in "5 < 6".
                    yield ['text', '<', [], false];
                    $end++;
                }
                $at = $end;
                continue;
            }
            $name = strtolower($tag[1]);
            $isEnd = $html[$at + 1] === '/';
            [$attributes, $at] = $this->attributes($html, $at + strlen($tag[0]));
            if ($attributes === null) {
                // A browser shows nothing of a tag that does not end.
                return;
            }
            $isClosed = !$isEnd && $html[$at - 2] === '/';
            if (in_array($name, self::DRAWINGS, true)) {
                $drawings = $isEnd ? max(0, $drawings - 1) : $drawings + ($isClosed ? 0 : 1);
            }
            if ($drawings === 0 && in_array($name, self::RAW, true)) {
                $at = $isEnd ? $at : $this->endOfRaw($html, $at, $name);
                continue;
            }
            yield $isEnd ? ['end', $name, [], false] : ['start', $name, $attributes, $isClosed];
        }
    }

    /**
     * Where a comment or something like it ends that begins here; the same place when there is none.
     *
     * @param string $html
     * @param int $at the place of a "<"
     * @return int
     */
    private function endOfNoTag(string $html, int $at): int
    {
        $isComment = substr($html, $at, 4) === '<!--';
        if (!$isComment && !in_array(substr($html, $at, 2), ['<!', '<?', '</'], true)) {
            return $at;
        }
        // "<!-->" is a whole comment.
        $end = $isComment ? strpos($html, '-->', $at + 2) : strpos($html, '>', $at);
        if ($end === false) {
            return strlen($html);
        }

        return $end + ($isComment ? 3 : 1);
    }

    /**
     * Where the end tag of an element begins whose content is no markup.
     *
     * @param string $html
     * @param int $at
     * @param string $name
     * @return int
     */
    private function endOfRaw(string $html, int $at, string $name): int
    {
        $isFound = preg_match('~</' . $name . '(?=[ \t\n\r\f/>])~i', $html, $end, PREG_OFFSET_CAPTURE, $at) === 1;

        return $isFound ? $end[0][1] : strlen($html);
    }

    /**
     * The plain attributes of a tag, and the place after its ">".
     *
     * @param string $html
     * @param int $at the place after the name of the element
     * @return array{array<string, string>|null, int} null: the tag does not end
     */
    private function attributes(string $html, int $at): array
    {
        $attributes = [];
        while (preg_match(self::ATTRIBUTE, $html, $part, PREG_UNMATCHED_AS_NULL, $at) === 1) {
            $at += strlen((string) $part[0]);
            if (($part[1] ?? null) !== null) {
                return [$attributes, $at];
            }
            $name = strtolower((string) ($part[2] ?? ''));
            if ($name === 'x-cloak') {
                $attributes[self::HIDDEN] = '';
            }
            // Of two with the same name a browser takes the first.
            if (!isset($attributes[$name]) && preg_match(self::PLAIN_ATTRIBUTE, $name) === 1) {
                $attributes[$name] = (string) ($part[3] ?? '');
            }
        }

        return [null, strlen($html)];
    }

    /**
     * Write a start tag.
     *
     * @param string $name
     * @param array<string, string> $attributes
     * @return string
     */
    private function startTag(string $name, array $attributes): string
    {
        if ($name === 'form') {
            $name = 'div';
            $attributes = array_diff_key($attributes, array_flip(self::FORM_ATTRIBUTES));
        }
        $tag = '<' . $name;
        foreach ($attributes as $attribute => $value) {
            $tag .= ' ' . $attribute . '="' . $this->escaped($value) . '"';
        }

        return $tag . '>';
    }

    /**
     * The same text, with every character as it is but the four that mean something in markup.
     *
     * DOMDocument does not know all names of characters that a browser knows, and would show "&check;" as it is
     * written. What was escaped is escaped again.
     *
     * @param string $text
     * @return string
     */
    private function escaped(string $text): string
    {
        // phpcs:ignore Magento2.Functions.DiscouragedFunction -- decoded once and escaped once: text stays text
        $decoded = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return strtr($decoded, ['&' => '&amp;', '<' => '&lt;', '>' => '&gt;', '"' => '&quot;']);
    }
}
