<?php

/**
 * @package     JTForum
 * @copyright   (C) 2026 Joomla! Türkiye
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

namespace JoomlaTR\Component\JtForum\Administrator\Model;

use Joomla\CMS\Language\Text;
use Joomla\CMS\Form\Form;
use Joomla\CMS\Form\FormFactoryAwareInterface;
use Joomla\CMS\Form\FormFactoryAwareTrait;
use Joomla\Database\QueryInterface;
use Joomla\CMS\MVC\Model\BaseModel;
use Joomla\CMS\User\CurrentUserInterface;
use Joomla\CMS\User\CurrentUserTrait;
use Joomla\Database\DatabaseAwareInterface;
use Joomla\Database\DatabaseAwareTrait;
use Joomla\Database\ParameterType;
use JoomlaTR\Component\JtForum\Administrator\Helper\WritePolicy;
use JoomlaTR\Component\JtForum\Administrator\Helper\Discovery;
use JoomlaTR\Component\JtForum\Administrator\Helper\AttachmentStorage;

\defined('_JEXEC') or die;

final class ModerationModel extends BaseModel implements DatabaseAwareInterface, CurrentUserInterface, FormFactoryAwareInterface
{
    use DatabaseAwareTrait;
    use CurrentUserTrait;
    use FormFactoryAwareTrait;

    private function categories(): array
    {
        $user = $this->getCurrentUser();

        if ($user->guest || $user->block || !$user->authorise('core.manage', 'com_jtforum')) {
            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }

        $levels = $user->getAuthorisedViewLevels();

        if (!$levels) {
            return [];
        }

        $db = $this->getDatabase();
        $extension = 'com_jtforum';
        $query = $db->createQuery()
            ->select($db->quoteName(['id', 'parent_id', 'title']))
            ->from($db->quoteName('#__categories'))
            ->where($db->quoteName('extension') . ' = :extension')
            ->bind(':extension', $extension)
            ->whereIn($db->quoteName('access'), array_map('intval', $levels), ParameterType::INTEGER)
            ->order($db->quoteName('lft') . ' ASC');
        $visible = [];
        $allowed = [];

        foreach ($db->setQuery($query)->loadAssocList() as $row) {
            $id = (int) $row['id'];
            $parent = (int) $row['parent_id'];

            if ($id <= 1 || ($parent !== 1 && !isset($visible[$parent]))) {
                continue;
            }

            $visible[$id] = true;

            if ($user->authorise('forum.moderate', 'com_jtforum.category.' . $id)) {
                $allowed[$id] = $row['title'];
            }
        }

        return $allowed;
    }

    public function getFilterForm(): Form
    {
        $form = $this->getFormFactory()->createForm('com_jtforum.moderation.filter', ['control' => '']);
        if (!$form->loadFile(dirname(__DIR__, 2) . '/forms/filter_moderation.xml')) {
            throw new \RuntimeException('Unable to load moderation filters');
        }
        $category = $form->getField('category', 'filter');
        if (!$category instanceof \Joomla\CMS\Form\Field\ListField) {
            throw new \RuntimeException('Missing moderation category filter');
        }
        foreach ($this->categories() as $id => $title) {
            $category->addOption($title, ['value' => (string) $id]);
        }
        $form->bind([
            'filter' => $this->getState('moderation.filters', []),
            'list' => $this->getState('moderation.list', []),
        ]);

        return $form;
    }

    private function filteredTopics(): QueryInterface
    {
        $allowed = $this->categories();
        $db = $this->getDatabase();
        $query = $db->createQuery()->from($db->quoteName('#__jtforum_topics', 't'));
        if (!$allowed) {
            return $query->where('1 = 0');
        }
        $query->whereIn($db->quoteName('t.catid'), array_keys($allowed), ParameterType::INTEGER);
        $filters = $this->getState('moderation.filters', []);
        $search = (string) ($filters['search'] ?? '');
        $state = (string) ($filters['state'] ?? '');
        $category = (int) ($filters['category'] ?? 0);
        if ($search !== '') {
            $term = '%' . $search . '%';
            $query->where('LOWER(' . $db->quoteName('t.title') . ') LIKE LOWER(:search)')
                ->bind(':search', $term);
        }
        if (in_array($state, ['0', '1'], true)) {
            $published = (int) $state;
            $query->where($db->quoteName('t.state') . ' = :state')
                ->bind(':state', $published, ParameterType::INTEGER);
        }
        if (($filters['reports'] ?? '') === '1') {
            $query->where('EXISTS (SELECT 1 FROM #__jtforum_reports rr WHERE rr.topic_id = t.id AND rr.state = 0)');
        }
        if ($category > 0) {
            $query->where($db->quoteName('t.catid') . ' = :category')
                ->bind(':category', $category, ParameterType::INTEGER);
        }

        return $query;
    }

    public function validatedOrder(string $value): string
    {
        $columns = ['report_count', 't.id', 't.title', 't.state', 'u.name', 't.created', 'c.title'];
        [$column, $direction] = array_pad(explode(' ', $value, 2), 2, '');
        if (in_array($column, $columns, true) && in_array(strtoupper($direction), ['ASC', 'DESC'], true)) {
            return $column . ' ' . strtoupper($direction);
        }

        return 'report_count DESC';
    }

    public function getAudit(int $topic): array
    {
        $this->getTopic($topic);
        $db = $this->getDatabase();
        $query = $db->createQuery()->select('operation, target_id, user_id, created')
            ->from($db->quoteName('#__jtforum_audit'))->where('topic_id = :id')
            ->bind(':id', $topic, ParameterType::INTEGER)->order('id DESC');

        return $db->setQuery($query, 0, 100)->loadAssocList();
    }

    public function getTopicCount(): int
    {
        $db = $this->getDatabase();

        return (int) $db->setQuery($this->filteredTopics()->select('COUNT(*)'))->loadResult();
    }

    public function getTopics(int $offset, int $limit = 30): array
    {
        $db = $this->getDatabase();
        $allowed = $this->categories();
        $list = $this->getState('moderation.list', []);
        [$column, $direction] = explode(' ', $this->validatedOrder($list['fullordering'] ?? ''));
        $order = $db->quoteName($column) . ' ' . $direction;
        if ($column !== 't.id') {
            $order .= ', ' . $db->quoteName('t.id') . ' DESC';
        }
        $query = $this->filteredTopics()
            ->join('INNER', $db->quoteName('#__categories', 'c') . ' ON c.id = t.catid')
            ->join('LEFT', $db->quoteName('#__users', 'u') . ' ON u.id = t.user_id')
            ->select($db->quoteName('u.name', 'author'))
            ->select($db->quoteName(['t.created', 't.id', 't.catid', 't.title', 't.state', 't.pinned', 't.locked', 't.accepted_post_id']))
            ->select('(SELECT COUNT(*) FROM ' . $db->quoteName('#__jtforum_reports', 'r')
                . ' WHERE ' . $db->quoteName('r.topic_id') . ' = ' . $db->quoteName('t.id')
                . ' AND ' . $db->quoteName('r.state') . ' = 0) AS ' . $db->quoteName('report_count'))
            ->order($order);
        $items = $db->setQuery($query, $offset, max(1, min(100, $limit)))->loadAssocList();
        foreach ($items as &$item) {
            $item['category_title'] = $allowed[(int) $item['catid']] ?? '';
        }
        unset($item);

        return $items;
    }

    public function getTopic(int $id): array
    {
        $allowed = $this->categories();

        if ($id <= 0 || !$allowed) {
            throw new \RuntimeException(Text::_('COM_JTFORUM_MOD_NOT_FOUND'), 404);
        }

        $db = $this->getDatabase();
        $query = $db->createQuery()
            ->select($db->quoteName(['id', 'user_id', 'catid', 'title', 'body', 'body_format', 'support_details',
                'state', 'pinned', 'locked', 'accepted_post_id']))
            ->from($db->quoteName('#__jtforum_topics'))
            ->where($db->quoteName('id') . ' = :id')
            ->bind(':id', $id, ParameterType::INTEGER)
            ->whereIn($db->quoteName('catid'), array_keys($allowed), ParameterType::INTEGER);
        $topic = $db->setQuery($query)->loadAssoc();

        if (!$topic) {
            throw new \RuntimeException(Text::_('COM_JTFORUM_MOD_NOT_FOUND'), 404);
        }

        return $topic;
    }

    public function getReplyCount(int $id): int
    {
        $this->getTopic($id);
        $db = $this->getDatabase();
        $query = $db->createQuery()->select('COUNT(*)')->from($db->quoteName('#__jtforum_posts'))
            ->where('topic_id = :id')->bind(':id', $id, ParameterType::INTEGER);

        return (int) $db->setQuery($query)->loadResult();
    }

    public function getReplies(int $id, int $offset): array
    {
        $this->getTopic($id);
        $db = $this->getDatabase();
        $query = $db->createQuery()
            ->select($db->quoteName(['id', 'user_id', 'body', 'body_format', 'state']))
            ->from($db->quoteName('#__jtforum_posts'))
            ->where($db->quoteName('topic_id') . ' = :id')
            ->bind(':id', $id, ParameterType::INTEGER)
            ->order($db->quoteName('id') . ' ASC');

        return $db->setQuery($query, $offset, 30)->loadAssocList();
    }

    private function setField(int $id, string $field, int $value): void
    {
        if (!in_array($field, ['state', 'pinned', 'locked', 'accepted_post_id'], true)) {
            throw new \InvalidArgumentException('Invalid field');
        }

        $db = $this->getDatabase();
        $query = $db->createQuery()
            ->update($db->quoteName('#__jtforum_topics'))
            ->set($db->quoteName($field) . ' = :value')
            ->where($db->quoteName('id') . ' = :id')
            ->bind(':value', $value, ParameterType::INTEGER)
            ->bind(':id', $id, ParameterType::INTEGER);
        $db->setQuery($query)->execute();
    }

    public function moderate(int $id, int $post, string $action): void
    {
        $this->getTopic($id);
        $db = $this->getDatabase();
        $keys = [];
        $db->transactionStart();

        try {
            WritePolicy::lock($db);
            // Serialize changes to the same topic.
            $query = $db->createQuery()
                ->update($db->quoteName('#__jtforum_topics'))
                ->set($db->quoteName('id') . ' = ' . $db->quoteName('id'))
                ->where($db->quoteName('id') . ' = :id')
                ->bind(':id', $id, ParameterType::INTEGER);
            $db->setQuery($query)->execute();
            $topic = $this->getTopic($id);
            $actions = [
                'publish' => ['state', 1],
                'unpublish' => ['state', 0],
                'pin' => ['pinned', 1],
                'unpin' => ['pinned', 0],
                'lock' => ['locked', 1],
                'unlock' => ['locked', 0],
                'unsolve' => ['accepted_post_id', 0],
            ];

            if ($action === 'delete_topic' || $action === 'delete_reply') {
                if (!$this->getCurrentUser()->authorise('core.delete', 'com_jtforum.category.' . $topic['catid'])) {
                    throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
                }
                $reply = $action === 'delete_reply';
                if (($reply && $post <= 0) || (!$reply && ($post !== 0 || (int) $topic['state'] !== 0))) {
                    throw new \RuntimeException(Text::_('COM_JTFORUM_MOD_INVALID'), 400);
                }
                $query = $db->createQuery()->select('storage_key')->from($db->quoteName('#__jtforum_attachments'))
                    ->where('topic_id = :id')->bind(':id', $id, ParameterType::INTEGER);
                if ($reply) {
                    $query->where('post_id = :post')->bind(':post', $post, ParameterType::INTEGER);
                }
                $keys = $db->setQuery($query)->loadColumn();
                if ($reply) {
                    $query = $db->createQuery()->delete($db->quoteName('#__jtforum_posts'))
                        ->where('id = :post AND topic_id = :id AND state = 0')
                        ->bind(':post', $post, ParameterType::INTEGER)->bind(':id', $id, ParameterType::INTEGER);
                    $db->setQuery($query)->execute();
                    if ($db->getAffectedRows() !== 1) {
                        throw new \RuntimeException(Text::_('COM_JTFORUM_MOD_NOT_FOUND'), 404);
                    }
                    if ((int) $topic['accepted_post_id'] === (int) $post) {
                        $this->setField($id, 'accepted_post_id', 0);
                    }
                    foreach (['attachments', 'likes', 'reports', 'queue'] as $table) {
                        $query = $db->createQuery()->delete($db->quoteName('#__jtforum_' . $table))
                            ->where('topic_id = :id AND post_id = :post')
                            ->bind(':id', $id, ParameterType::INTEGER)->bind(':post', $post, ParameterType::INTEGER);
                        $db->setQuery($query)->execute();
                    }
                } else {
                    $query = $db->createQuery()->delete($db->quoteName('#__jtforum_subscriptions'))
                        ->where('target_type = ' . $db->quote('topic'))->where('target_id = :id')
                        ->bind(':id', $id, ParameterType::INTEGER);
                    $db->setQuery($query)->execute();
                    $query = $db->createQuery()->delete($db->quoteName('#__jtforum_topics'))
                        ->where('id = :id')->bind(':id', $id, ParameterType::INTEGER);
                    $db->setQuery($query)->execute();
                }
            } elseif ($action === 'remove_attachment') {
                if ($post <= 0) {
                    throw new \RuntimeException(Text::_('COM_JTFORUM_MOD_INVALID'), 400);
                }
                // Resolve the private key only within this authorized topic.
                $query = $db->createQuery()
                    ->select($db->quoteName('storage_key'))
                    ->from($db->quoteName('#__jtforum_attachments'))
                    ->where($db->quoteName('topic_id') . ' = :topic')
                    ->where($db->quoteName('id') . ' = :attachment')
                    ->bind(':topic', $id, ParameterType::INTEGER)
                    ->bind(':attachment', $post, ParameterType::INTEGER);
                $key = $db->setQuery($query)->loadResult();
                if ($key === null) {
                    throw new \RuntimeException(Text::_('COM_JTFORUM_MOD_NOT_FOUND'), 404);
                }
                $keys[] = (string) $key;
                $query = $db->createQuery()
                    ->delete($db->quoteName('#__jtforum_attachments'))
                    ->where($db->quoteName('topic_id') . ' = :topic')
                    ->where($db->quoteName('id') . ' = :attachment')
                    ->bind(':topic', $id, ParameterType::INTEGER)
                    ->bind(':attachment', $post, ParameterType::INTEGER);
                $db->setQuery($query)->execute();
            } elseif ($action === 'resolve_reports') {
                $query = $db->createQuery()
                    ->update($db->quoteName('#__jtforum_reports'))
                    ->set($db->quoteName('state') . ' = 1')
                    ->where($db->quoteName('topic_id') . ' = :topic')
                    ->where($db->quoteName('post_id') . ' = :post')
                    ->bind(':topic', $id, ParameterType::INTEGER)
                    ->bind(':post', $post, ParameterType::INTEGER);
                $db->setQuery($query)->execute();
            } elseif (isset($actions[$action])) {
                [$field, $value] = $actions[$action];
                $this->setField($id, $field, $value);
            } elseif (in_array($action, ['accept', 'hide_reply', 'show_reply'], true)) {
                $query = $db->createQuery()
                    ->select($db->quoteName('state'))
                    ->from($db->quoteName('#__jtforum_posts'))
                    ->where($db->quoteName('topic_id') . ' = :topic')
                    ->where($db->quoteName('id') . ' = :post')
                    ->bind(':topic', $id, ParameterType::INTEGER)
                    ->bind(':post', $post, ParameterType::INTEGER);
                if ($action === 'accept') {
                    $query->where('user_id > 0');
                }
                $state = $db->setQuery($query)->loadResult();

                if ($state === null || $post <= 0) {
                    throw new \RuntimeException(Text::_('COM_JTFORUM_MOD_NOT_FOUND'), 404);
                }

                if ($action === 'accept') {
                    if ((int) $state !== 1 || (int) $topic['state'] !== 1) {
                        throw new \RuntimeException(Text::_('COM_JTFORUM_MOD_INVALID'), 400);
                    }

                    $this->setField($id, 'accepted_post_id', $post);
                } else {
                    $newState = $action === 'show_reply' ? 1 : 0;
                    $query = $db->createQuery()
                        ->update($db->quoteName('#__jtforum_posts'))
                        ->set($db->quoteName('state') . ' = :state')
                        ->where($db->quoteName('topic_id') . ' = :topic')
                        ->where($db->quoteName('id') . ' = :post')
                        ->bind(':state', $newState, ParameterType::INTEGER)
                        ->bind(':topic', $id, ParameterType::INTEGER)
                        ->bind(':post', $post, ParameterType::INTEGER);
                    $db->setQuery($query)->execute();

                    if (!$newState && (int) $topic['accepted_post_id'] === (int) $post) {
                        $this->setField($id, 'accepted_post_id', 0);
                    }
                }
            } else {
                throw new \RuntimeException(Text::_('COM_JTFORUM_MOD_INVALID'), 400);
            }

            if (in_array($action, ['unpublish', 'delete_topic'], true)) {
                Discovery::invalidate($db, $id);
            }
            if ($action === 'publish') {
                Discovery::syncTags($db, $id);
            }
            AttachmentStorage::retire($db, $keys);
            $audit = (object) [
                'topic_id' => $id,
                'target_id' => $post,
                'operation' => $action,
                'user_id' => (int) $this->getCurrentUser()->id,
                'created' => gmdate('Y-m-d H:i:s'),
            ];
            $db->insertObject('#__jtforum_audit', $audit);
            $db->transactionCommit();
        } catch (\Throwable $error) {
            $db->transactionRollback();
            throw $error;
        }

        if ($action === 'publish') {
            Discovery::refresh($id);
        }
        if ($keys) {
            AttachmentStorage::cleanup($db);
        }
    }

    public function getReports(int $topicId): array
    {
        $this->getTopic($topicId);
        $db = $this->getDatabase();
        $query = $db->createQuery()
            ->select($db->quoteName(['post_id', 'reason']))
            ->select('COUNT(*) AS ' . $db->quoteName('total'))
            ->from($db->quoteName('#__jtforum_reports'))
            ->where($db->quoteName('topic_id') . ' = :topic')
            ->where($db->quoteName('state') . ' = 0')
            ->bind(':topic', $topicId, ParameterType::INTEGER)
            ->group($db->quoteName(['post_id', 'reason']))
            ->order($db->quoteName('post_id') . ' ASC');

        return $db->setQuery($query, 0, 100)->loadAssocList();
    }

    public function getAttachments(int $id, array $postIds): array
    {
        $this->getTopic($id);
        $db = $this->getDatabase();
        $query = $db->createQuery()
            ->select($db->quoteName(['id', 'post_id', 'name', 'mime', 'size_bytes']))
            ->from($db->quoteName('#__jtforum_attachments'))
            ->where($db->quoteName('topic_id') . ' = :topic')
            ->bind(':topic', $id, ParameterType::INTEGER)
            ->whereIn($db->quoteName('post_id'), array_merge([0], array_map('intval', $postIds)), ParameterType::INTEGER)
            ->order($db->quoteName('id') . ' ASC');
        $result = [];
        foreach ($db->setQuery($query)->loadAssocList() as $row) {
            $result[(int) $row['post_id']][] = $row;
        }

        return $result;
    }
}
