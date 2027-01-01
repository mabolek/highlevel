<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Data;

/**
 * Turns XML into an array and back. The names also work in Fluid:
 *
 * - <title>Text</title> becomes "title" with a text.
 * - Attributes start with an underscore: <enclosure url="…"/> becomes "enclosure" with "_url".
 * - The text of an element that also has attributes or other elements is in "_text".
 * - Elements that occur several times become a list.
 * - <dc:creator> becomes "dc_creator".
 *
 * Not everything survives a round trip: prefixes are lost, and so is the order of elements with different names, and
 * the position of text between elements. To encode an element with a prefix, use its real name, such as "dc:creator".
 */
final class Xml
{
    private const ATTRIBUTE = '_';
    private const TEXT = '_text';

    /** Characters that cannot be in XML, not even encoded */
    private const INVALID_CHARACTERS = '/[^\x09\x0A\x0D\x20-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u';

    /**
     * @param list<string> $lists Names of elements that are always a list, also if there is only one
     * @throws InvalidDataException
     */
    public static function decode(string $xml, array $lists = []): array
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
            throw new InvalidDataException('This is not XML.', 1767267930);
        }

        // A few lines with entities can become gigabytes of text. No normal service needs them.
        if (($document->doctype?->entities->length ?? 0) > 0) {
            throw new InvalidDataException('XML that defines entities is not supported.', 1767267931);
        }

        return [self::getName($root) => self::convertElement($root, $lists)];
    }

    /**
     * @param array $data With one key, which is the name of the outermost element
     * @throws InvalidDataException
     */
    public static function encode(array $data): string
    {
        $root = reset($data);

        if (count($data) !== 1 || array_is_list($data) || (is_array($root) && $root !== [] && array_is_list($root))) {
            throw new InvalidDataException('XML needs exactly one outermost element.', 1767267936);
        }

        $document = new \DOMDocument('1.0', 'UTF-8');
        self::addElement($document, $document, (string)key($data), $root);

        return (string)$document->saveXML();
    }

    /**
     * @param list<string> $lists
     */
    private static function convertElement(\DOMElement $element, array $lists): string|array
    {
        $attributes = [];
        $children = [];
        $text = '';

        foreach ($element->attributes as $attribute) {
            $attributes['_' . self::getName($attribute)] = $attribute->nodeValue ?? '';
        }

        foreach ($element->childNodes as $node) {
            if ($node instanceof \DOMElement) {
                $children[self::getName($node)][] = self::convertElement($node, $lists);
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

    private static function addElement(\DOMDocument $document, \DOMNode $parent, string $name, mixed $value): void
    {
        $element = self::create($name, static fn(): \DOMElement|false => $document->createElement($name));
        $parent->appendChild($element);

        foreach (is_array($value) ? $value : [self::TEXT => $value] as $key => $item) {
            $key = (string)$key;

            if ($key === self::TEXT) {
                $element->appendChild($document->createTextNode(self::getText($key, $item)));
            } elseif (str_starts_with($key, self::ATTRIBUTE)) {
                $attribute = substr($key, strlen(self::ATTRIBUTE));
                $text = self::getText($key, $item);
                self::create($attribute, static fn(): mixed => $element->setAttribute($attribute, $text));
            } else {
                foreach (is_array($item) && array_is_list($item) ? $item : [$item] as $child) {
                    self::addElement($document, $element, $key, $child);
                }
            }
        }
    }

    /**
     * @template T
     * @param \Closure(): T $create
     * @return T
     * @throws InvalidDataException
     */
    private static function create(string $name, \Closure $create): mixed
    {
        try {
            return $create();
        } catch (\DOMException | \ValueError) {
            throw new InvalidDataException(
                '"%s" is not a valid name in XML.',
                1767267937,
                [$name]
            );
        }
    }

    /**
     * @throws InvalidDataException
     */
    private static function getText(string $name, mixed $value): string
    {
        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }

        if ($value !== null && !is_scalar($value)) {
            throw new InvalidDataException(
                '"%s" must be a text.',
                1767267938,
                [$name]
            );
        }

        if (preg_match(self::INVALID_CHARACTERS, (string)$value) !== 0) {
            throw new InvalidDataException('The text contains characters that cannot be in XML.', 1767267939);
        }

        return (string)$value;
    }
}
