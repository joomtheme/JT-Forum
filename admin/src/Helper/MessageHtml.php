<?php

/**
 * @package     JTForum
 * @copyright   (C) 2026 Joomla! Türkiye
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

namespace JoomlaTR\Component\JtForum\Administrator\Helper;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMText;

\defined('_JEXEC') or die;

/**
 * Reconstruct a deliberately small HTML vocabulary without any attributes.
 */
final class MessageHtml
{
    private const TAGS = ['p', 'br', 'strong', 'b', 'em', 'i', 'u', 's', 'ul', 'ol', 'li',
        'blockquote', 'pre', 'code', 'h2', 'h3', 'h4', 'h5', 'h6', 'hr', 'sub', 'sup'];

    public static function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public static function sanitize(string $value): string
    {
        if (strlen($value) > 60000 || !mb_check_encoding($value, 'UTF-8') || str_contains($value, "\0")) {
            throw new \InvalidArgumentException('Invalid message');
        }

        $doc = new DOMDocument('1.0', 'UTF-8');
        $loaded = $doc->loadHTML(
            '<!DOCTYPE html><html><head><meta charset="UTF-8"></head><body>' . $value . '</body></html>',
            LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING
        );
        $body = $doc->getElementsByTagName('body')->item(0);

        if (!$loaded || !$body) {
            return '';
        }

        $html = self::children($body, 0);

        if (strlen($html) > 60000) {
            throw new \InvalidArgumentException('Invalid message');
        }

        return $html;
    }

    private static function children(DOMNode $parent, int $depth): string
    {
        if ($depth > 64) {
            return '';
        }

        $html = '';

        foreach ($parent->childNodes as $node) {
            if ($node instanceof DOMText) {
                $html .= self::escape($node->nodeValue ?? '');
            } elseif ($node instanceof DOMElement) {
                $tag = strtolower($node->tagName);

                if (in_array($tag, self::TAGS, true)) {
                    $html .= in_array($tag, ['br', 'hr'], true)
                        ? '<' . $tag . '>'
                        : '<' . $tag . '>' . self::children($node, $depth + 1) . '</' . $tag . '>';
                } elseif (in_array($tag, ['div', 'span', 'a', 'font'], true)) {
                    $html .= self::children($node, $depth + 1);
                }
            }
        }

        return $html;
    }

    public static function render(string $value, int $format): string
    {
        if ($format !== 1) {
            return self::escape($value);
        }

        try {
            return self::sanitize($value);
        } catch (\InvalidArgumentException) {
            return self::escape($value);
        }
    }
}
