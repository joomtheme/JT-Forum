<?php

/**
 * @package     JTForum
 * @copyright   (C) 2026 Joomla! Türkiye
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

namespace JoomlaTR\Component\JtForum\Administrator\Helper;

use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

\defined('_JEXEC') or die;

final class Erasure
{
    /** Preserve thread structure and other authors' contributions, never original text. */
    public static function remove(DatabaseInterface $db, int $id): void
    {
        if ($id < 1) {
            return;
        }
        $db->transactionStart();
        try {
            WritePolicy::lock($db);
            foreach (['topics', 'posts'] as $table) {
                $opening = $table === 'topics';
                $source = $db->quoteName('#__jtforum_' . $table);
                $owned = $db->createQuery()->select('id')->from($source)->where('user_id = :owner');
                $condition = ($opening ? 'post_id = 0 AND topic_id' : 'post_id') . ' IN (' . $owned . ')';
                $query = $db->createQuery()->select('storage_key')->from($db->quoteName('#__jtforum_attachments'))
                    ->where($condition)->bind(':owner', $id, ParameterType::INTEGER);
                AttachmentStorage::retire($db, $db->setQuery($query)->loadColumn());
                foreach (['attachments', 'queue', 'likes', 'reports'] as $related) {
                    $query = $db->createQuery()->delete($db->quoteName('#__jtforum_' . $related))
                        ->where($condition)->bind(':owner', $id, ParameterType::INTEGER);
                    $db->setQuery($query)->execute();
                }
                if (!$opening) {
                    $reset = $db->createQuery()->update($db->quoteName('#__jtforum_topics'))
                        ->set('accepted_post_id = 0')->where('accepted_post_id IN (' . $owned . ')')
                        ->bind(':owner', $id, ParameterType::INTEGER);
                    $db->setQuery($reset)->execute();
                } else {
                    $owned->bind(':owner', $id, ParameterType::INTEGER);
                    foreach ($db->setQuery($owned)->loadColumn() as $topic) {
                        Discovery::invalidate($db, (int) $topic);
                    }
                    $query = $db->createQuery()->delete($db->quoteName('#__jtforum_topic_tags'))
                        ->where('topic_id IN (' . $owned . ')')->bind(':owner', $id, ParameterType::INTEGER);
                    $db->setQuery($query)->execute();
                }
                $query = $db->createQuery()->update($source)->set('user_id = 0')->set('body_format = 0')
                    ->set('body = ' . $db->quote(''))->where('user_id = :owner')
                    ->bind(':owner', $id, ParameterType::INTEGER);
                if ($opening) {
                    $query->set('support_details = NULL')->set('title = ' . $db->quote('[…]'));
                }
                $db->setQuery($query)->execute();
            }
            foreach (['likes', 'reports', 'subscriptions', 'limits', 'queue'] as $table) {
                $query = $db->createQuery()->delete($db->quoteName('#__jtforum_' . $table))
                    ->where('user_id = :id')->bind(':id', $id, ParameterType::INTEGER);
                $db->setQuery($query)->execute();
            }
            $query = $db->createQuery()->update($db->quoteName('#__jtforum_audit'))->set('user_id = 0')
                ->where('user_id = :id')->bind(':id', $id, ParameterType::INTEGER);
            $db->setQuery($query)->execute();
            $db->transactionCommit();
        } catch (\Throwable $error) {
            $db->transactionRollback();
            throw $error;
        }
        AttachmentStorage::cleanup($db);
    }
}
