<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Http;

/**
 * Turns XML into an array with names that also work in Fluid:
 *
 * - <title>Text</title> becomes "title" with a text.
 * - Attributes start with an underscore: <enclosure url="…"/> becomes "enclosure" with "_url".
 * - The text of an element that also has attributes or other elements is in "_text".
 * - <dc:creator> becomes "dc_creator".
 * - Elements that occur several times become a list.
 */
final class XmlParser
{
    /**
     * @param list<string> $lists Names of elements that are always a list, also if there is only one
     * @throws InvalidResponseException
     */
    public static function parse(string $xml, array $lists = []): array
    {
        $document = new \DOMDocument();
        $useErrors = libxml_use_internal_errors(true);

        try {
            $isValid = $xml !== '' && $document->loadXML($xml, LIBXML_NONET | LIBXML_COMPACT);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($useErrors);
        }

        $root = $document->documentElement;

        if (!$isValid || $root === null) {
            throw new InvalidResponseException('The answer of the service is not XML.', 1767267930);
        }

        // A few lines with entities can become gigabytes of text. No normal service needs them.
        if (($document->doctype?->entities->length ?? 0) > 0) {
            throw new InvalidResponseException('XML that defines entities is not supported.', 1767267931);
        }

        return [self::getName($root) => self::convert($root, $lists)];
    }

    /**
     * @param list<string> $lists
     */
    private static function convert(\DOMElement $element, array $lists): string|array
    {
        $attributes = [];
        $children = [];
        $text = '';

        foreach ($element->attributes as $attribute) {
            $attributes['_' . self::getName($attribute)] = $attribute->nodeValue ?? '';
        }

        foreach ($element->childNodes as $node) {
            if ($node instanceof \DOMElement) {
                $children[self::getName($node)][] = self::convert($node, $lists);
            } elseif ($node instanceof \DOMText) {
                $text .= $node->data;
            }
        }

        $text = trim($text);

        if ($attributes === [] && $children === []) {
            return $text;
        }

        foreach ($children as $name => $values) {
            $children[$name] = count($values) > 1 || in_array($name, $lists, true) ? $values : $values[0];
        }

        return [...$attributes, ...($text === '' ? [] : ['_text' => $text]), ...$children];
    }

    private static function getName(\DOMNode $node): string
    {
        return strtr($node->nodeName, [':' => '_', '.' => '_']);
    }
}
