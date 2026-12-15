<?php

/**
 * @package     JTForum
 * @copyright   (C) 2026 Joomla! Türkiye
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

namespace JoomlaTR\Component\JtForum\Administrator\Model;

use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Model\BaseModel;
use Joomla\CMS\User\CurrentUserInterface;
use Joomla\CMS\User\CurrentUserTrait;
use Joomla\Database\DatabaseAwareInterface;
use Joomla\Database\DatabaseAwareTrait;
use Joomla\Database\ParameterType;
use JoomlaTR\Component\JtForum\Administrator\Helper\AttachmentStorage;

\defined('_JEXEC') or die;

final class DashboardModel extends BaseModel implements DatabaseAwareInterface, CurrentUserInterface
{
    use DatabaseAwareTrait;
    use CurrentUserTrait;

    private function checkAccess(): void
    {
        $user = $this->getCurrentUser();
        if ($user->guest || $user->block || !$user->authorise('core.admin', 'com_jtforum')) {
            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }
    }

    public function getLegacyCount(): int
    {
        $this->checkAccess();
        $db = $this->getDatabase();
        $query = $db->createQuery()
            ->select('COUNT(*)')
            ->from($db->quoteName('#__jtforum_attachments'))
            ->where($db->quoteName('storage_key') . ' = ' . $db->quote(''));

        return (int) $db->setQuery($query)->loadResult();
    }

    public function migrateAttachments(): int
    {
        $this->checkAccess();
        AttachmentStorage::directory(true);
        $db = $this->getDatabase();
        $query = $db->createQuery()
            ->select($db->quoteName(['id', 'topic_id']))
            ->from($db->quoteName('#__jtforum_attachments'))
            ->where($db->quoteName('storage_key') . ' = ' . $db->quote(''))
            ->order($db->quoteName('id') . ' ASC');
        $rows = $db->setQuery($query, 0, 10)->loadAssocList();
        $count = 0;

        foreach ($rows as $row) {
            $id = (int) $row['id'];
            $topic = (int) $row['topic_id'];
            $key = '';
            $committing = false;
            $db->transactionStart();
            try {
                // Use the existing topic lock convention to serialize moderator removal.
                $query = $db->createQuery()
                    ->update($db->quoteName('#__jtforum_topics'))
                    ->set($db->quoteName('id') . ' = ' . $db->quoteName('id'))
                    ->where($db->quoteName('id') . ' = :topic')
                    ->bind(':topic', $topic, ParameterType::INTEGER);
                $db->setQuery($query)->execute();
                $query = $db->createQuery()
                    ->select($db->quoteName(['payload', 'size_bytes', 'digest']))
                    ->from($db->quoteName('#__jtforum_attachments'))
                    ->where($db->quoteName('id') . ' = :id')
                    ->where($db->quoteName('storage_key') . ' = ' . $db->quote(''))
                    ->bind(':id', $id, ParameterType::INTEGER);
                $file = $db->setQuery($query)->loadAssoc();
                if ($file) {
                    $bytes = AttachmentStorage::readLegacy($file['payload'], (int) $file['size_bytes'], $file['digest']);
                    $key = AttachmentStorage::write($bytes, (int) $file['size_bytes'], $file['digest']);
                    // The file was read back and hash-checked before clearing the old payload.
                    $query = $db->createQuery()
                        ->update($db->quoteName('#__jtforum_attachments'))
                        ->set($db->quoteName('storage_key') . ' = :key')
                        ->set($db->quoteName('payload') . ' = ' . $db->quote(''))
                        ->where($db->quoteName('id') . ' = :id')
                        ->where($db->quoteName('storage_key') . ' = ' . $db->quote(''))
                        ->bind(':key', $key)
                        ->bind(':id', $id, ParameterType::INTEGER);
                    $db->setQuery($query)->execute();
                    if ($db->getAffectedRows() !== 1) {
                        throw new \RuntimeException(Text::_('COM_JTFORUM_STORAGE_UNAVAILABLE'));
                    }
                }
                $committing = true;
                $db->transactionCommit();
                if ($file) {
                    $count++;
                }
            } catch (\Throwable $error) {
                $db->transactionRollback();
                if (!$committing) {
                    AttachmentStorage::remove($key);
                }
                throw new \RuntimeException(Text::sprintf('COM_JTFORUM_MIGRATION_FAILED', $id), 0, $error);
            }
        }

        return $count;
    }
}
