<?php

namespace Modules\Channels\Services;

use DOMDocument;
use DOMElement;

/**
 * Reads and writes XML and JSON as the same thing: lists of items with values found by path, such as "details/color"
 * or, for an attribute, "price/@currency".
 */
final class Feed
{
    public const MAX_BYTES = 10485760;
    public const MAX_ITEMS = 20000;

    /** Names that are valid in XML and in JSON. Only the prefix of Google is known. */
    private const NAME = '(g:)?[A-Za-z_][A-Za-z0-9_.\-]*';
    public const PATH = 'regex_match[/\A' . self::NAME . '(\/' . self::NAME . ')*\z/]';
    public const VALUE_PATH = 'regex_match[/\A(' . self::NAME . '\/)*@?' . self::NAME . '\z/]';

    /** @return list<array> */
    public static function read(string $content, bool $json, string $itemPath): array
    {
        if (strlen($content) > self::MAX_BYTES) {
            throw new ChannelException(lang('Channels.too_big', [self::MAX_BYTES / 1048576]));
        }
        $items = self::all($json ? self::fromJson($content) : self::fromXml($content), $itemPath);
        if ($items === []) {
            throw new ChannelException(lang('Channels.no_items'));
        }
        if (count($items) > self::MAX_ITEMS) {
            throw new ChannelException(lang('Channels.too_many', [self::MAX_ITEMS]));
        }

        return $items;
    }

    /** Every object found in a path, whether there is one or a list. @return list<array> */
    public static function all(array $node, string $path): array
    {
        $found = [$node];
        foreach ($path === '' ? [] : explode('/', $path) as $name) {
            $next = [];
            foreach ($found as $item) {
                foreach (array_is_list($item) ? $item : [$item] as $one) {
                    if (is_array($one) && isset($one[$name])) {
                        $next[] = is_array($one[$name]) ? $one[$name] : [];
                    }
                }
            }
            $found = $next;
        }
        $items = [];
        foreach ($found as $item) {
            array_push($items, ...(array_is_list($item) ? $item : [$item]));
        }

        return array_values(array_filter($items, static fn (mixed $item): bool => is_array($item) && $item !== []));
    }

    /** The first value of a path, or null when the item does not have it. */
    public static function value(array $item, string $path): ?string
    {
        $value = $item;
        foreach (explode('/', $path) as $name) {
            $value = is_array($value) && $value !== [] && array_is_list($value) ? $value[0] : $value;
            if (!is_array($value) || !isset($value[$name])) {
                return null;
            }
            $value = $value[$name];
        }
        $value = is_array($value) && $value !== [] && array_is_list($value) ? $value[0] : $value;
        $value = is_array($value) ? $value['#'] ?? null : $value;

        return match (true) {
            is_bool($value) => $value ? '1' : '0',
            is_scalar($value) => trim((string) $value),
            default => null,
        };
    }

    /** Puts a value in a path of an item that is being built. */
    public static function put(array &$item, string $path, string $value): void
    {
        $names = explode('/', $path);
        $last = array_pop($names);
        $at = &$item;
        foreach ($names as $name) {
            $at[$name] ??= [];
            $at[$name] = is_array($at[$name]) ? $at[$name] : ['#' => $at[$name]];
            $at = &$at[$name];
        }
        if (isset($at[$last]) && is_array($at[$last])) {
            $at[$last]['#'] = $value;
        } else {
            $at[$last] = $value;
        }
    }

    /** @param list<array> $items */
    public static function write(array $items, bool $json, string $itemPath): string
    {
        $names = $itemPath === '' ? [] : explode('/', $itemPath);
        if ($json) {
            foreach (array_reverse($names) as $name) {
                $items = [$name => $items];
            }

            return json_encode($items, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        }
        $document = new DOMDocument('1.0', 'UTF-8');
        $document->formatOutput = true;
        $name = array_pop($names);
        $at = $document;
        foreach ($names as $parent) {
            $at = $at->appendChild($document->createElement($parent));
        }
        foreach ($items as $item) {
            self::element($document, $at, $name, $item);
        }
        if (str_contains($document->saveXML(), '<g:')) {
            $document->documentElement->setAttribute('xmlns:g', 'http://base.google.com/ns/1.0');
        }

        return $document->saveXML();
    }

    private static function element(DOMDocument $document, \DOMNode $parent, string $name, array|string $value): void
    {
        if (is_array($value) && $value !== [] && array_is_list($value)) {
            foreach ($value as $one) {
                self::element($document, $parent, $name, $one);
            }

            return;
        }
        $element = $parent->appendChild($document->createElement($name));
        foreach (is_array($value) ? $value : ['#' => $value] as $key => $child) {
            if ($key === '#') {
                $element->appendChild($document->createTextNode(self::printable($child)));
            } elseif ($key[0] === '@') {
                $element->setAttribute(substr($key, 1), self::printable($child));
            } else {
                self::element($document, $element, $key, $child);
            }
        }
    }

    /** XML does not accept control characters. */
    private static function printable(string $text): string
    {
        return preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', $text) ?? '';
    }

    private static function fromJson(string $content): array
    {
        $data = json_decode($content, true, 64, JSON_BIGINT_AS_STRING);

        return is_array($data) ? $data : throw new ChannelException(lang('Channels.unreadable'));
    }

    private static function fromXml(string $content): array
    {
        $previous = libxml_use_internal_errors(true);
        $document = new DOMDocument();
        $valid = $content !== '' && $document->loadXML($content, LIBXML_NONET | LIBXML_NOCDATA);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        // A DOCTYPE can read files of the server or grow without end; no product feed needs it.
        if (!$valid || $document->doctype !== null) {
            throw new ChannelException(lang('Channels.unreadable'));
        }
        $root = self::node($document->documentElement);

        return [$document->documentElement->nodeName => is_array($root) ? $root : ['#' => $root]];
    }

    private static function node(DOMElement $element): array|string
    {
        $node = [];
        foreach ($element->attributes as $attribute) {
            $node['@' . $attribute->nodeName] = $attribute->nodeValue;
        }
        $children = [];
        $text = '';
        foreach ($element->childNodes as $child) {
            if ($child instanceof DOMElement) {
                $children[$child->nodeName][] = self::node($child);
            } elseif ($child instanceof \DOMText) {
                $text .= $child->nodeValue;
            }
        }
        if ($node === [] && $children === []) {
            return trim($text);
        }
        foreach ($children as $name => $list) {
            $node[$name] = count($list) === 1 ? $list[0] : $list;
        }

        return trim($text) === '' ? $node : $node + ['#' => trim($text)];
    }
}
