<?php

/**
 * @package     JTForum
 * @copyright   (C) 2026 Joomla! Türkiye
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

namespace JoomlaTR\Component\JtForum\Administrator\Helper;

use Joomla\CMS\Filter\OutputFilter;
use Joomla\CMS\Language\Text;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

\defined('_JEXEC') or die;

/**
 * Share the category's URL namespace with its immediate subcategories.
 *
 * @since  Unreleased
 */
final class TopicAlias
{
	/**
	 * Allocate under the existing forum write lock. Missing fields in old
	 * template overrides and title-only edits must not move existing URLs.
	 *
	 * @param   DatabaseInterface  $db        Forum database.
	 * @param   integer            $category  Parent category ID.
	 * @param   array              $data      Submitted topic fields.
	 * @param   array|null         $topic     Original topic when editing.
	 *
	 * @return  string
	 */
	public static function forSave(DatabaseInterface $db, int $category, array $data, ?array $topic = null): string
	{
		$input = $data['alias'] ?? '';

		if (!is_string($input) || mb_strlen($input) > 180)
		{
			throw new \InvalidArgumentException(Text::_('COM_JTFORUM_ALIAS_INVALID'));
		}

		$input = trim($input);

		if (!empty($topic['alias']) && ($input === '' || $input === $topic['alias']))
		{
			return $topic['alias'];
		}

		$base = self::slug($input !== '' ? $input : $data['title']);

		return self::allocate($db, $category, [0 => $base], (int) ($topic['id'] ?? 0))[0];
	}

	/**
	 * Normalize a single path segment, leaving room for collision suffixes.
	 *
	 * @param   string  $title  Title or explicit alias.
	 *
	 * @return  string
	 */
	private static function slug(string $title): string
	{
		// Joomla expands ö and ü to oe and ue. Use Turkish spelling in all entry points.
		$title = strtr($title, ['Ö' => 'O', 'ö' => 'o', 'Ü' => 'U', 'ü' => 'u']);
		$alias = OutputFilter::stringURLSafe($title, 'en-GB');

		// A typographic dash can become a hyphen between two whitespace separators.
		$alias = rtrim(substr(preg_replace('/-{2,}/', '-', $alias), 0, 166), '-');

		if ($alias === '')
		{
			return 'discussion';
		}

		return ctype_digit($alias) ? 't-' . $alias : $alias;
	}

	/**
	 * Probe only proposed names. Reserve hidden topics and unpublished child
	 * categories too, so publication cannot silently change the destination.
	 *
	 * @param   DatabaseInterface  $db        Forum database.
	 * @param   integer            $category  Parent category ID.
	 * @param   array              $bases     Candidate slugs by topic ID.
	 * @param   integer            $exclude   Existing topic being edited.
	 * @param   array              $offsets   Suffix counters shared by consecutive batches.
	 *
	 * @return  array
	 */
	private static function allocate(DatabaseInterface $db, int $category, array $bases, int $exclude = 0, array &$offsets = []): array
	{
		$children = $db->createQuery()->select('alias')->from('#__categories')
			->where("extension = 'com_jtforum' AND parent_id = :category")
			->bind(':category', $category, ParameterType::INTEGER);
		$reserved = array_fill_keys($db->setQuery($children)->loadColumn(), true);

		do
		{
			$used = $reserved;
			$pending = [];
			$next = array_intersect_key($offsets, array_flip($bases));

			foreach ($bases as $id => $base)
			{
				$name = isset($next[$base]) ? $base . '-' . (++$next[$base]) : $base;

				while (isset($used[$name]))
				{
					$next[$base] = ($next[$base] ?? 1) + 1;
					$name = $base . '-' . $next[$base];
				}

				$pending[$id] = $name;
				$used[$name] = true;
			}

			$probes = array_values($pending);

			// Probe a block of suffixes on retries for a frequently used title.
			$base = reset($bases);

			if (count($bases) === 1 && isset($next[$base]))
			{
				for ($i = 1; $i <= 100; $i++)
				{
					$probes[] = $base . '-' . ($next[$base] + $i);
				}
			}

			$query = $db->createQuery()->select('alias')->from('#__jtforum_topics')
				->where('catid = :category AND id <> :exclude')
				->bind(':category', $category, ParameterType::INTEGER)
				->bind(':exclude', $exclude, ParameterType::INTEGER)
				->whereIn('alias', $probes, ParameterType::STRING);
			$taken = array_fill_keys($db->setQuery($query)->loadColumn(), true);

			// Recalculate the entire batch in ID order when a stored name wins.
			$reserved += $taken;
			$taken = array_intersect_key($taken, array_flip($pending));
		}
		while ($taken);

		$offsets = $next;

		return $pending;
	}

	/**
	 * Only visit missing aliases, in bounded batches. Completed batches
	 * survive interruption and are never renumbered when installation resumes.
	 *
	 * @param   DatabaseInterface  $db  Forum database.
	 *
	 * @return  void
	 */
	public static function backfill(DatabaseInterface $db): void
	{
		$query = $db->createQuery()->select('DISTINCT catid')->from('#__jtforum_topics')->where('alias IS NULL');

		foreach ($db->setQuery($query)->loadColumn() as $category)
		{
			$category = (int) $category;
			$offsets = [];

			do
			{
				$db->transactionStart();

				try
				{
					WritePolicy::lock($db);
					$query = $db->createQuery()->select('id, title')->from('#__jtforum_topics')
						->where('catid = :category AND alias IS NULL')->bind(':category', $category, ParameterType::INTEGER)
						->order('id')->setLimit(250);
					$rows = $db->setQuery($query)->loadAssocList('id', 'title');

					if ($rows)
					{
						$aliases = self::allocate($db, $category, array_map(self::slug(...), $rows), 0, $offsets);
						$cases = [];

						foreach ($aliases as $id => $alias)
						{
							$cases[] = 'WHEN ' . (int) $id . ' THEN ' . $db->quote($alias);
						}

						$update = $db->createQuery()->update('#__jtforum_topics')
							->set('alias = CASE id ' . implode(' ', $cases) . ' END')
							->where('alias IS NULL')->whereIn('id', array_keys($aliases), ParameterType::INTEGER);
						$db->setQuery($update)->execute();
					}

					$db->transactionCommit();
				}
				catch (\Throwable $error)
				{
					$db->transactionRollback();

					throw $error;
				}
			}
			while (count($rows) === 250);
		}
	}

	/**
	 * Move a conflicting topic when a child category is added, renamed or moved.
	 *
	 * @param   DatabaseInterface  $db      Forum database.
	 * @param   integer            $parent  Parent category ID.
	 * @param   string             $alias   Saved child alias.
	 *
	 * @return  void
	 */
	public static function reserveChild(DatabaseInterface $db, int $parent, string $alias): void
	{
		if ($parent <= 1)
		{
			return;
		}

		$db->transactionStart();

		try
		{
			WritePolicy::lock($db);
			$query = $db->createQuery()->select('id')->from('#__jtforum_topics')
				->where('catid = :parent AND alias = :alias')
				->bind(':parent', $parent, ParameterType::INTEGER)->bind(':alias', $alias);
			$id = (int) $db->setQuery($query)->loadResult();

			if ($id)
			{
				$name = self::allocate($db, $parent, [$id => self::slug($alias)])[$id];
				$query = $db->createQuery()->update('#__jtforum_topics')->set('alias = :name')
					->bind(':name', $name)->where('id = :id')->bind(':id', $id, ParameterType::INTEGER);
				$db->setQuery($query)->execute();
			}

			$db->transactionCommit();
		}
		catch (\Throwable $error)
		{
			$db->transactionRollback();

			throw $error;
		}
	}
}
