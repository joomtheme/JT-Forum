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
 * Reconstruct a deliberately small HTML vocabulary with validated links and safe targets.
 *
 * @since  1.0.1
 */
final class MessageHtml
{
	private const TAGS = ['p', 'br', 'strong', 'b', 'em', 'i', 'u', 's', 'ul', 'ol', 'li',
		'blockquote', 'pre', 'code', 'h2', 'h3', 'h4', 'h5', 'h6', 'hr', 'sub', 'sup'];

	/**
	 * Encode text for HTML output.
	 *
	 * @param   string  $value  Plain text.
	 *
	 * @return  string
	 *
	 * @since   1.0.1
	 */
	public static function escape(string $value): string
	{
		return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
	}

	/**
	 * Rebuild a forum message before storage or display.
	 *
	 * @param   string  $value  Submitted markup.
	 *
	 * @return  string
	 *
	 * @since   1.0.1
	 */
	public static function sanitize(string $value): string
	{
		if (strlen($value) > 60000 || !mb_check_encoding($value, 'UTF-8') || str_contains($value, "\0"))
		{
			throw new \InvalidArgumentException('Invalid message');
		}

		$doc = new DOMDocument('1.0', 'UTF-8');
		$loaded = $doc->loadHTML(
			'<!DOCTYPE html><html><head><meta charset="UTF-8"></head><body>' . $value . '</body></html>',
			LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING
		);
		$body = $doc->getElementsByTagName('body')->item(0);

		if (!$loaded || !$body)
		{
			return '';
		}

		$html = self::children($body, 0);

		if (strlen($html) > 60000)
		{
			throw new \InvalidArgumentException('Invalid message');
		}

		return $html;
	}

	/**
	 * DOM has already decoded HTML entities. Keep root paths local and
	 * never interpret a scheme-relative URL or a backslash as a path.
	 *
	 * @param   string  $href  Decoded destination.
	 *
	 * @return  boolean
	 *
	 * @since   1.1.2
	 */
	private static function validLink(string $href): bool
	{
		if ($href === '' || preg_match('/[\p{C}\p{Z}<>"{}|^`\\\\]|%(?![a-f0-9]{2})/iu', $href))
		{
			return false;
		}

		if (str_starts_with($href, '/'))
		{
			return !str_starts_with($href, '//');
		}

		// Validate international path text in its percent-encoded form.
		$url = preg_replace_callback('/[^\x00-\x7f]+/', static fn ($match) => rawurlencode($match[0]), $href);

		return preg_match('~^https?://~i', $href) === 1
			&& filter_var($url, FILTER_VALIDATE_URL) !== false
			&& parse_url($href, PHP_URL_USER) === null;
	}

	/**
	 * Render allowed child nodes within the nesting limit.
	 *
	 * @param   DOMNode  $parent  Container node.
	 * @param   int      $depth   Current depth.
	 *
	 * @return  string
	 *
	 * @since   1.0.1
	 */
	private static function children(DOMNode $parent, int $depth): string
	{
		if ($depth > 64)
		{
			return '';
		}

		$html = '';

		foreach ($parent->childNodes as $node)
		{
			if ($node instanceof DOMText)
			{
				$html .= self::escape($node->nodeValue ?? '');
			}
			elseif ($node instanceof DOMElement)
			{
				$tag = strtolower($node->tagName);

				if (in_array($tag, self::TAGS, true))
				{
					$html .= in_array($tag, ['br', 'hr'], true)
						? '<' . $tag . '>'
						: '<' . $tag . '>' . self::children($node, $depth + 1) . '</' . $tag . '>';
				}
				elseif ($tag === 'a')
				{
					$href = $node->getAttribute('href');
					$label = self::children($node, $depth + 1);
					$target = strtolower($node->getAttribute('target')) === '_blank'
						? ' target="_blank" rel="noopener noreferrer"'
						: '';
					$html .= self::validLink($href)
						? '<a href="' . self::escape($href) . '"' . $target . '>' . $label . '</a>'
						: $label;
				}
				elseif (in_array($tag, ['div', 'span', 'font'], true))
				{
					$html .= self::children($node, $depth + 1);
				}
			}
		}

		return $html;
	}

	/**
	 * Display legacy messages as text and filter formatted posts.
	 *
	 * @param   string  $value   Stored body.
	 * @param   int     $format  Body format.
	 *
	 * @return  string
	 *
	 * @since   1.0.1
	 */
	public static function render(string $value, int $format): string
	{
		if ($format !== 1)
		{
			return self::escape($value);
		}

		try
		{
			return self::sanitize($value);
		}
		catch (\InvalidArgumentException)
		{
			return self::escape($value);
		}
	}
}
