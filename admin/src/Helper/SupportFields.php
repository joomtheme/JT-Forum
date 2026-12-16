<?php

/**
 * @package     JTForum
 * @copyright   (C) 2026 Joomla! Türkiye
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

namespace JoomlaTR\Component\JtForum\Administrator\Helper;

use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/**
 * Category policy and topic-level values. Replies never use this data.
 *
 * @since  1.1.0
 */
final class SupportFields
{
	public const LIMITS = ['joomla' => 80, 'php' => 80, 'hosting' => 120, 'website' => 2048];

	/**
	 * Normalize administrator choices without changing display order.
	 *
	 * @param   string  $lines  One option per line.
	 *
	 * @return  array
	 *
	 * @since   1.1.0
	 */
	public static function choices(string $lines): array
	{
		$choices = array_map('trim', preg_split('/\R/u', $lines) ?: []);

		return array_values(array_unique(array_filter($choices, 'strlen')));
	}

	/**
	 * Build enabled field definitions for this category only.
	 *
	 * @param   array  $params  Category parameters.
	 *
	 * @return  array
	 *
	 * @since   1.1.0
	 */
	public static function configuration(array $params): array
	{
		$fields = [];

		foreach (self::LIMITS as $name => $limit)
		{
			$mode = $params['support_' . $name] ?? 'off';

			if (!in_array($mode, ['required', 'optional'], true))
			{
				continue;
			}

			$fields[$name] = [
				'required' => $mode === 'required' && $name !== 'website',
				'options' => in_array($name, ['joomla', 'php'], true)
					? self::choices((string) ($params['support_' . $name . '_options'] ?? '')) : null,
				'limit' => $limit,
			];
		}

		return $fields;
	}

	/**
	 * Whitelist fields and bound draft storage, including invalid URLs on redirects.
	 *
	 * @param   array  $input  Submitted technical details.
	 *
	 * @return  array
	 *
	 * @since   1.1.0
	 */
	public static function draft(array $input): array
	{
		$result = [];

		foreach (self::LIMITS as $key => $limit)
		{
			if (is_string($input[$key] ?? null))
			{
				$result[$key] = mb_substr($input[$key], 0, $limit, 'UTF-8');
			}
		}

		return $result;
	}

	/**
	 * Read saved details from an authorized topic.
	 *
	 * @param   array  $topic  Topic record.
	 *
	 * @return  array
	 *
	 * @since   1.1.0
	 */
	public static function stored(array $topic): array
	{
		return self::draft((array) json_decode($topic['support_details'] ?? '{}', true));
	}

	/**
	 * Require values on new topics and preserve historical choices on edit.
	 *
	 * @param   array       $fields  Enabled fields.
	 * @param   array       $data    Submitted form.
	 * @param   array|null  $topic   Original record when editing.
	 *
	 * @return  string|null
	 *
	 * @since   1.1.0
	 */
	public static function validate(array $fields, array $data, ?array $topic = null): ?string
	{
		$values = $topic === null ? [] : self::stored($topic);
		$input = $data['support'] ?? [];

		if (!is_array($input))
		{
			throw new \InvalidArgumentException(Text::_('COM_JTFORUM_SUPPORT_INVALID'));
		}

		foreach ($fields as $name => $field)
		{
			$old = $values[$name] ?? '';
			$raw = $input[$name] ?? $old;
			$label = Text::_('COM_JTFORUM_SUPPORT_' . strtoupper($name));

			if (!is_string($raw) || !mb_check_encoding($raw, 'UTF-8') || mb_strlen($raw) > $field['limit']
				|| preg_match('/[\x00-\x1f\x7f]/', $raw))
			{
				throw new \InvalidArgumentException(Text::sprintf('COM_JTFORUM_SUPPORT_VALUE_INVALID', $label));
			}

			$value = trim($raw);

			if ($value === '')
			{
				if ($field['required'] && ($topic === null || $old !== ''))
				{
					throw new \InvalidArgumentException(Text::sprintf('COM_JTFORUM_SUPPORT_REQUIRED_ERROR', $label));
				}

				unset($values[$name]);
				continue;
			}

			if ($field['options'] !== null && $value !== $old && !in_array($value, $field['options'], true))
			{
				throw new \InvalidArgumentException(Text::sprintf('COM_JTFORUM_SUPPORT_VALUE_INVALID', $label));
			}

			if ($name === 'website' && (!preg_match('#^https?://#i', $value) || !filter_var($value, FILTER_VALIDATE_URL)
				|| parse_url($value, PHP_URL_USER) !== null))
			{
				throw new \InvalidArgumentException(Text::_('COM_JTFORUM_SUPPORT_URL_ERROR'));
			}

			$values[$name] = $value;
		}

		return $values ? json_encode($values, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) : null;
	}
}
