<?php

/**
 * @package     JTForum
 * @copyright   (C) 2026 Joomla! Türkiye
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

namespace JoomlaTR\Component\JtForum\Administrator\Helper;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Language\Text;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

\defined('_JEXEC') or die;

/** Called first inside a write transaction, before any snapshot read or topic lock. */
final class WritePolicy
{
    public static function lock(DatabaseInterface $db): void
    {
        $query = $db->createQuery()->update($db->quoteName('#__jtforum_limits'))
            ->set('actions = 1 - actions')->where('user_id = 0');
        $db->setQuery($query)->execute();
        if ($db->getAffectedRows() !== 1) {
            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 503);
        }
    }

    public static function check(DatabaseInterface $db, int $user, int $topic = 0): void
    {
        if ($user <= 0) {
            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }
        self::lock($db);
        // View increments do not take the global write lock. Lock the topic
        // before reading the rate window creates a repeatable-read snapshot.
        // Otherwise MariaDB may reject the later topic update with error 1020.
        if ($topic > 0) {
            $query = $db->createQuery()->update($db->quoteName('#__jtforum_topics'))
                ->set($db->quoteName('id') . ' = ' . $db->quoteName('id'))
                ->where('id = :topic')->bind(':topic', $topic, ParameterType::INTEGER);
            $db->setQuery($query)->execute();
        }
        $query = $db->createQuery()->select('*')->from($db->quoteName('#__jtforum_limits'))
            ->where('user_id = :user')->bind(':user', $user, ParameterType::INTEGER);
        $row = $db->setQuery($query)->loadObject();
        $now = time();
        if (!$row) {
            $row = (object) ['user_id' => $user, 'window_start' => $now, 'actions' => 1];
            $db->insertObject('#__jtforum_limits', $row);

            return;
        }
        if ($now - (int) $row->window_start >= 60) {
            $row->window_start = $now;
            $row->actions = 0;
        }
        $limit = (int) ComponentHelper::getParams('com_jtforum')->get('actions_per_minute', 30);
        if (++$row->actions > max(1, min(600, $limit))) {
            throw new \RuntimeException(Text::_('COM_JTFORUM_RATE_LIMIT'), 429);
        }
        $db->updateObject('#__jtforum_limits', $row, 'user_id');
    }

    public static function checkQuota(DatabaseInterface $db, array $files): void
    {
        if (!$files) {
            return;
        }
        $query = $db->createQuery()->select('SUM(size_bytes)')->from($db->quoteName('#__jtforum_attachments'));
        $usage = (int) $db->setQuery($query)->loadResult();
        $limit = (int) ComponentHelper::getParams('com_jtforum')->get('quota_mib', 512);
        if ($usage + array_sum(array_column($files, 'size_bytes')) > 1048576 * max(1, min(1048576, $limit))) {
            throw new \InvalidArgumentException(Text::_('COM_JTFORUM_QUOTA'));
        }
    }
}
