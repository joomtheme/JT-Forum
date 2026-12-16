<?php

/**
 * @package     JTForum
 * @copyright   (C) 2026 Joomla! Türkiye
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

namespace JoomlaTR\Plugin\Privacy\Jtforum\Extension;

use Joomla\CMS\Event\Privacy\RemoveDataEvent;
use JoomlaTR\Component\JtForum\Administrator\Helper\AttachmentStorage;
use JoomlaTR\Component\JtForum\Administrator\Helper\Erasure;
use Joomla\CMS\Event\Privacy\ExportRequestEvent;
use Joomla\Database\ParameterType;
use Joomla\Event\SubscriberInterface;

\defined('_JEXEC') or die;

/**
 * Export a requester's own forum records; do not expose private storage keys.
 */
final class Jtforum extends \Joomla\Component\Privacy\Administrator\Plugin\PrivacyPlugin implements SubscriberInterface
{
    private const DOMAINS = [
        'topics' => ['id', 'catid', 'title', 'body', 'body_format', 'support_details', 'created', 'state'],
        'posts' => ['id', 'topic_id', 'body', 'body_format', 'created', 'state'],
        'likes' => ['topic_id', 'post_id'],
        'subscriptions' => ['target_type', 'target_id', 'notify'],
        'audit' => ['topic_id', 'target_id', 'operation', 'created'],
        'queue' => ['topic_id', 'post_id', 'attempts', 'next_try'],
        'reports' => ['topic_id', 'post_id', 'reason', 'created', 'state'],
    ];

    public static function getSubscribedEvents(): array
    {
        return [
            'onPrivacyExportRequest' => 'exportForum',
            'onPrivacyRemoveData' => 'removeForum',
        ];
    }

    public function exportForum(ExportRequestEvent $event): void
    {
        $user = $event->getUser();
        if (!$user || (int) $user->id <= 0) {
            return;
        }

        $id = (int) $user->id;
        $db = $this->getDatabase();
        $domains = [];
        foreach (self::DOMAINS as $table => $fields) {
            $domain = $this->createDomain('jtforum_' . $table, 'JT Forum ' . $table);
            $query = $db->createQuery()
                ->select($db->quoteName($fields))
                ->from($db->quoteName('#__jtforum_' . $table))
                ->where($db->quoteName('user_id') . ' = :user')
                ->bind(':user', $id, ParameterType::INTEGER);
            foreach ($db->setQuery($query)->loadAssocList() as $row) {
                $domain->addItem($this->createItemFromArray($row));
            }
            $domains[] = $domain;
        }

        $domain = $this->createDomain('jtforum_attachments', 'JT Forum attachments');
        foreach (['topics', 'posts'] as $table) {
            $query = $db->createQuery()
                ->select($db->quoteName(['a.id', 'a.topic_id', 'a.post_id', 'a.name', 'a.mime', 'a.size_bytes', 'a.created', 'a.digest', 'a.storage_key', 'a.payload']))
                ->from($db->quoteName('#__jtforum_attachments', 'a'))
                ->join('INNER', $db->quoteName('#__jtforum_' . $table, 'm')
                    . ' ON ' . $db->quoteName('m.id') . ' = ' . $db->quoteName($table === 'topics' ? 'a.topic_id' : 'a.post_id'))
                ->where($db->quoteName('m.user_id') . ' = :user')
                ->bind(':user', $id, ParameterType::INTEGER);
            if ($table === 'topics') {
                $query->where($db->quoteName('a.post_id') . ' = 0');
            } else {
                $query->where($db->quoteName('m.topic_id') . ' = ' . $db->quoteName('a.topic_id'));
            }
            foreach ($db->setQuery($query)->loadAssocList() as $row) {
                $bytes = $row['storage_key'] !== ''
                    ? AttachmentStorage::read($row['storage_key'], (int) $row['size_bytes'], $row['digest'])
                    : AttachmentStorage::readLegacy($row['payload'], (int) $row['size_bytes'], $row['digest']);
                unset($row['storage_key'], $row['payload']);
                $row['content_base64'] = base64_encode($bytes);
                $domain->addItem($this->createItemFromArray($row));
            }
        }
        $domains[] = $domain;
        $event->addResult($domains);
    }

    public function removeForum(RemoveDataEvent $event): void
    {
        Erasure::remove($this->getDatabase(), (int) ($event->getUser()->id ?? 0));
    }
}
