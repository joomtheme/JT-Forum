<?php

/**
 * @package     JTForum
 * @copyright   (C) 2026 Joomla! Türkiye
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

namespace JoomlaTR\Component\JtForum\Site\Model;

use JoomlaTR\Component\JtForum\Administrator\Helper\SupportFields;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Form\Form;
use Joomla\CMS\Language\LanguageFactoryAwareInterface;
use Joomla\CMS\Language\LanguageFactoryAwareTrait;
use Joomla\CMS\Log\Log;
use Joomla\CMS\Mail\MailerFactoryAwareInterface;
use Joomla\CMS\Mail\MailerFactoryAwareTrait;
use Joomla\CMS\Mail\MailTemplate;
use Joomla\CMS\User\User;
use Joomla\CMS\User\UserFactoryAwareInterface;
use Joomla\CMS\User\UserFactoryAwareTrait;
use Joomla\CMS\Form\FormFactoryAwareInterface;
use Joomla\CMS\Form\FormFactoryAwareTrait;
use Joomla\CMS\Language\LanguageHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Model\BaseModel;
use Joomla\CMS\User\CurrentUserInterface;
use Joomla\CMS\User\CurrentUserTrait;
use Joomla\Database\DatabaseAwareInterface;
use Joomla\Database\DatabaseAwareTrait;
use Joomla\Database\ParameterType;
use JoomlaTR\Component\JtForum\Administrator\Helper\MessageHtml;
use JoomlaTR\Component\JtForum\Administrator\Helper\TopicAlias;
use JoomlaTR\Component\JtForum\Administrator\Helper\WritePolicy;
use JoomlaTR\Component\JtForum\Administrator\Helper\Discovery;
use JoomlaTR\Component\JtForum\Administrator\Helper\AttachmentPolicy;
use JoomlaTR\Component\JtForum\Administrator\Helper\AttachmentStorage;
use JoomlaTR\Component\JtForum\Administrator\Helper\ReportOptions;

\defined('_JEXEC') or die;

/**
 * Read and write discussions using Joomla's injected database and identity.
 */
final class ForumModel extends BaseModel implements DatabaseAwareInterface, CurrentUserInterface, FormFactoryAwareInterface, MailerFactoryAwareInterface, UserFactoryAwareInterface, LanguageFactoryAwareInterface
{
    public const REPLIES_PER_PAGE = 50;

    use DatabaseAwareTrait;
    use CurrentUserTrait;
    use FormFactoryAwareTrait;
    use MailerFactoryAwareTrait;
    use UserFactoryAwareTrait;
    use LanguageFactoryAwareTrait;

    public function getCategories(): array
    {
        return $this->getCategoriesFor($this->getCurrentUser());
    }

    private function getCategoriesFor(User $user): array
    {
        $levels = $user->getAuthorisedViewLevels();

        if (!$levels) {
            return [];
        }

        $db = $this->getDatabase();
        $extension = 'com_jtforum';
        $query = $db->createQuery()
            ->select($db->quoteName(['id', 'parent_id', 'title', 'description', 'params', 'access']))
            ->from($db->quoteName('#__categories'))
            ->where($db->quoteName('extension') . ' = :extension')
            ->bind(':extension', $extension, ParameterType::STRING)
            ->where($db->quoteName('published') . ' = 1')
            ->whereIn($db->quoteName('access'), array_map('intval', $levels), ParameterType::INTEGER)
            ->order($db->quoteName('lft') . ' ASC');

        $language = $this->getState('forum.language');

        if ($language !== null) {
            $query->whereIn($db->quoteName('language'), ['*', $language], ParameterType::STRING);
        }

        $db->setQuery($query);

        return self::visibleTree($db->loadAssocList());
    }

    /**
     * Fail closed when any ancestor is hidden, missing or outside this extension.
     * The native Joomla category root has ID 1; rows arrive in nested-set order.
     */
    public static function visibleTree(array $rows): array
    {
        $visible = [];

        foreach ($rows as $row) {
            $id = (int) $row['id'];
            $parent = (int) $row['parent_id'];

            if ($id <= 1 || isset($visible[$id]) || $id === $parent) {
                continue;
            }

            if ($parent !== 1 && !isset($visible[$parent])) {
                continue;
            }

            $title = (string) $row['title'];
            $params = json_decode((string) ($row['params'] ?? '{}'), true);
            $icon = $params['forum_icon'] ?? '';
            $tone = $params['forum_tone'] ?? '';
            $visible[$id] = [
				'public' => (int) ($row['access'] ?? 0) === 1 && ($parent === 1 || $visible[$parent]['public']),
				'support' => is_array($params) ? SupportFields::configuration($params) : [],
                'description' => trim(strip_tags((string) ($row['description'] ?? ''))),
                'icon' => in_array($icon, ['comments', 'code', 'users', 'star', 'book'], true) ? $icon : 'folder',
                'tone' => in_array($tone, ['teal', 'amber', 'rose', 'blue'], true) ? $tone : 'default',
                'id' => $id,
                'parent_id' => $parent,
                'title' => $title,
                'depth' => $parent === 1 ? 0 : $visible[$parent]['depth'] + 1,
                'path' => $parent === 1 ? $title : $visible[$parent]['path'] . ' / ' . $title,
            ];
        }

        return $visible;
    }

    public function getSelectedCategory(array $categories): ?array
    {
        $id = (int) $this->getState('forum.category', 0);

        if ($id === 0) {
            return null;
        }

        if (!isset($categories[$id])) {
            throw new \RuntimeException(Text::_('COM_JTFORUM_CATEGORY_NOT_FOUND'), 404);
        }

        return $categories[$id];
    }

    public function canPost(int $categoryId, string $action): bool
    {
        $user = $this->getCurrentUser();

        return $categoryId > 1 && !$user->guest && !$user->block
            && $user->authorise($action, 'com_jtforum.category.' . $categoryId);
    }

    public function getForm(string $type): Form
    {
        if (!in_array($type, ['topic', 'reply'], true)) {
            throw new \InvalidArgumentException('Unknown form type');
        }

        $form = $this->getFormFactory()->createForm('com_jtforum.' . $type, ['control' => 'jform']);

        if (!$form->loadFile(dirname(__DIR__, 2) . '/forms/' . $type . '.xml')) {
            throw new \RuntimeException('Unable to load discussion form');
        }

        return $form;
    }

    public function getAvailableTags(): array
    {
        $levels = $this->getCurrentUser()->getAuthorisedViewLevels();
        if (!$levels) {
            return [];
        }
        $db = $this->getDatabase();
        $query = $db->createQuery()
            ->select($db->quoteName(['id', 'parent_id', 'title']))
            ->from($db->quoteName('#__tags'))
            ->where($db->quoteName('id') . ' > 1')
            ->where($db->quoteName('published') . ' = 1')
            ->whereIn($db->quoteName('access'), array_map('intval', $levels), ParameterType::INTEGER)
            ->order($db->quoteName('lft') . ' ASC');
        $language = $this->getState('forum.language');
        if ($language !== null) {
            $query->whereIn($db->quoteName('language'), ['*', $language], ParameterType::STRING);
        }

        return self::visibleTree($db->setQuery($query)->loadAssocList());
    }

    public function getTopicTags(array $topicIds, array $tags): array
    {
        if (!$topicIds || !$tags) {
            return [];
        }
        $db = $this->getDatabase();
        $query = $db->createQuery()
            ->select($db->quoteName(['topic_id', 'tag_id']))
            ->from($db->quoteName('#__jtforum_topic_tags'))
            ->whereIn($db->quoteName('topic_id'), array_map('intval', $topicIds), ParameterType::INTEGER)
            ->whereIn($db->quoteName('tag_id'), array_keys($tags), ParameterType::INTEGER);
        $result = [];

        foreach ($db->setQuery($query)->loadAssocList() as $row) {
            $result[(int) $row['topic_id']][] = $tags[(int) $row['tag_id']];
        }

        return $result;
    }

    private function validateTags(int $categoryId, array $data): array
    {
        $values = $data['tags'] ?? [];
        if (!is_array($values) || count($values) > 5) {
            throw new \InvalidArgumentException(Text::_('COM_JTFORUM_TAG_INVALID'));
        }
        if (!$values) {
            return [];
        }
        if (!$this->canPost($categoryId, 'forum.tag')) {
            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }
        $allowed = $this->getAvailableTags();
        $ids = [];
        foreach ($values as $value) {
            if ((!is_int($value) && !is_string($value)) || !ctype_digit((string) $value) || !isset($allowed[(int) $value])) {
                throw new \InvalidArgumentException(Text::_('COM_JTFORUM_TAG_INVALID'));
            }
            $ids[] = (int) $value;
        }

        return array_values(array_unique($ids));
    }

	/**
	 * Count only published discussions and replies in the visible category tree.
	 *
	 * @param   array  $categories     Visible category tree keyed by ID.
	 * @param   bool   $includeLatest  Include the most recent discussion.
	 *
	 * @return  array
	 */
	public function getCategoryStats(array $categories, bool $includeLatest = false): array
	{
		if (!$categories)
		{
			return [];
		}

		$db = $this->getDatabase();
		$query = $db->createQuery();
		$ids = $query->bindArray(array_keys($categories), ParameterType::INTEGER);
		$visible = $db->createQuery()
			->from($db->quoteName('#__jtforum_topics', 't'))
			->join($includeLatest ? 'LEFT' : 'INNER', $db->quoteName('#__jtforum_posts', 'p') . ' ON p.topic_id = t.id AND p.state = 1')
			->where('t.state = 1')
			->where('t.catid IN (' . implode(',', $ids) . ')');

		if ($includeLatest)
		{
			// Rank a single row per topic. Equal timestamps break on ID for deterministic links.
			$activity = 'COALESCE(MAX(p.created), t.created)';
			$visible->select('t.catid, t.id, t.title, ' . $activity . ' AS activity')
				->select('COUNT(*) OVER (PARTITION BY t.catid) AS topics')
				->select('SUM(COUNT(p.id)) OVER (PARTITION BY t.catid) AS replies')
				->select('ROW_NUMBER() OVER (PARTITION BY t.catid ORDER BY ' . $activity . ' DESC, t.id DESC) AS position_in_category')
				->group('t.catid, t.id, t.title, t.created');
			$query->select('ranked.*')->from('(' . $visible . ') AS ranked')->where('ranked.position_in_category = 1');
		}
		else
		{
			// Count topics independently so popular threads do not multiply the topic rows.
			$categoryIds = $query->bindArray(array_keys($categories), ParameterType::INTEGER);
			$topics = $db->createQuery()
				->select('catid, COUNT(*) AS topics')
				->from($db->quoteName('#__jtforum_topics'))
				->where('state = 1')
				->where('catid IN (' . implode(',', $categoryIds) . ')')
				->group('catid');
			$visible->select('t.catid, COUNT(*) AS replies')->group('t.catid');
			$query->select('summary.catid, summary.topics, COALESCE(activity.replies, 0) AS replies')
				->from('(' . $topics . ') AS summary')
				->leftJoin('(' . $visible . ') AS activity ON activity.catid = summary.catid');
		}

		return $db->setQuery($query)->loadAssocList('catid');
	}

    public function getTopics(array $categories, ?array $selected, int $offset): array
    {
        $ids = $selected === null ? array_keys($categories) : [$selected['id']];

        if (!$ids) {
            return [];
        }

        $db = $this->getDatabase();
        $participant = $db->createQuery()
            ->select('p.user_id')
            ->from($db->quoteName('#__jtforum_posts', 'p'))
            ->where('p.topic_id = t.id AND p.state = 1 AND p.user_id <> t.user_id AND p.user_id > 0')
            ->order('p.id DESC')->setLimit(1);
        $query = $db->createQuery()
            ->select($db->quoteName(['t.id', 't.catid', 't.title', 't.created', 't.locked', 't.pinned', 't.user_id', 't.view_count']))
            ->select('(' . $participant . ') AS participant_id')
            ->select('COALESCE(answer.id, 0) AS accepted_post_id')
            ->from($db->quoteName('#__jtforum_topics', 't'))
            ->leftJoin($db->quoteName('#__jtforum_posts', 'answer')
                . ' ON answer.id = t.accepted_post_id AND answer.topic_id = t.id AND answer.state = 1')
            ->where($db->quoteName('t.state') . ' = 1')
            ->whereIn($db->quoteName('t.catid'), $ids, ParameterType::INTEGER);
        $tagId = (int) $this->getState('forum.tag', 0);
        if ($tagId > 0) {
            if (!isset($this->getAvailableTags()[$tagId])) {
                throw new \RuntimeException(Text::_('COM_JTFORUM_TAG_INVALID'), 404);
            }
            $tagQuery = $db->createQuery()
                ->select('1')
                ->from($db->quoteName('#__jtforum_topic_tags', 'tt'))
                ->where($db->quoteName('tt.topic_id') . ' = ' . $db->quoteName('t.id'))
                ->where($db->quoteName('tt.tag_id') . ' = :tag');
            $query->where('EXISTS (' . $tagQuery . ')')->bind(':tag', $tagId, ParameterType::INTEGER);
        }
        $filter = $this->getState('forum.filter', 'latest');

        // Broad activity sorts would otherwise run two correlated aggregates per topic.
        // Selective views can use the existing topic/state index for just the matching IDs.
        if (!$selected && !$tagId && in_array($filter, ['latest', 'all', 'home', 'popular', 'unsolved'], true)) {
            $stats = $db->createQuery()
                ->select('topic_id, COUNT(*) AS replies, MAX(created) AS last_reply')
                ->from($db->quoteName('#__jtforum_posts'))
                ->where('state = 1')
                ->group('topic_id');
            $query->leftJoin('(' . $stats . ') AS activity ON activity.topic_id = t.id')
                ->select('COALESCE(activity.replies, 0) AS reply_count')
                ->select('COALESCE(activity.last_reply, t.created) AS last_activity');
        } else {
            $replyCount = $db->createQuery()
                ->select('COUNT(*)')
                ->from($db->quoteName('#__jtforum_posts', 'p'))
                ->where($db->quoteName('p.topic_id') . ' = ' . $db->quoteName('t.id'))
                ->where($db->quoteName('p.state') . ' = 1');
            $lastReply = $db->createQuery()
                ->select('MAX(' . $db->quoteName('p.created') . ')')
                ->from($db->quoteName('#__jtforum_posts', 'p'))
                ->where($db->quoteName('p.topic_id') . ' = ' . $db->quoteName('t.id'))
                ->where($db->quoteName('p.state') . ' = 1');
            $query->select('(' . $replyCount . ') AS reply_count')
                ->select('COALESCE((' . $lastReply . '), t.created) AS last_activity');
        }

        if (in_array($filter, ['following', 'followedtopics', 'followedcategories'], true)) {
            $userId = (int) $this->getCurrentUser()->id;
            $subscription = $db->createQuery()
                ->select('1')
                ->from($db->quoteName('#__jtforum_subscriptions', 's'))
                ->where($db->quoteName('s.user_id') . ' = :follower')
                ->where('((' . $db->quoteName('s.target_type') . ' = ' . $db->quote('topic')
                    . ' AND ' . $db->quoteName('s.target_id') . ' = ' . $db->quoteName('t.id') . ') OR ('
                    . $db->quoteName('s.target_type') . ' = ' . $db->quote('category')
                    . ' AND ' . $db->quoteName('s.target_id') . ' = ' . $db->quoteName('t.catid') . '))');
            if ($filter !== 'following') {
                $target = $filter === 'followedtopics' ? 'topic' : 'category';
                $subscription->where($db->quoteName('s.target_type') . ' = :target');
                $query->bind(':target', $target);
            }
            $query->where('EXISTS (' . $subscription . ')')
                ->bind(':follower', $userId, ParameterType::INTEGER);
        } elseif ($filter === 'solved') {
            $query->where('answer.id IS NOT NULL');
        } elseif ($filter === 'unsolved') {
            $query->where('answer.id IS NULL');
        }

        $query->order($db->quoteName('t.pinned') . ' DESC');

        if ($filter === 'popular') {
            $query->order($db->quoteName('reply_count') . ' DESC');
        }

        $query->order($db->quoteName('last_activity') . ' DESC')
            ->order($db->quoteName('t.id') . ' DESC');

        return $db->setQuery($query, $offset, 31)->loadAssocList();
    }

    /** Count a confirmed browser impression without storing reader identities. */
    public function recordView(int $id): void
    {
        $topic = $this->getTopic($id, $this->getCategories());
        $category = (int) $topic['catid'];
        $db = $this->getDatabase();
        $query = $db->createQuery()->update($db->quoteName('#__jtforum_topics'))
            ->set('view_count = view_count + 1')
            ->where('state = 1 AND id = :topic AND catid = :category')
            ->bind(':topic', $id, ParameterType::INTEGER)
            ->bind(':category', $category, ParameterType::INTEGER);
        $db->setQuery($query)->execute();
    }

    public function getTopic(int $id, array $categories): array
    {
        if ($id <= 0 || !$categories) {
            throw new \RuntimeException(Text::_('COM_JTFORUM_TOPIC_NOT_FOUND'), 404);
        }

        $db = $this->getDatabase();
        $query = $db->createQuery()
			->select($db->quoteName(['id', 'catid', 'title', 'alias', 'body', 'body_format', 'support_details',
				'user_id', 'created', 'locked', 'pinned', 'accepted_post_id']))
            ->from($db->quoteName('#__jtforum_topics'))
            ->where($db->quoteName('id') . ' = :id')
            ->bind(':id', $id, ParameterType::INTEGER)
            ->where($db->quoteName('state') . ' = 1')
            ->whereIn($db->quoteName('catid'), array_keys($categories), ParameterType::INTEGER);

        $topic = $db->setQuery($query)->loadAssoc();

        if (!$topic) {
            throw new \RuntimeException(Text::_('COM_JTFORUM_TOPIC_NOT_FOUND'), 404);
        }

        return $topic;
    }

    /** Reply positions use the same publication predicate and ID order as getReplies. */
    public function getDiscussion(int $topicId, array $categories): array
    {
        $topic = $this->getTopic($topicId, $categories);
        $db = $this->getDatabase();
        $solution = (int) $topic['accepted_post_id'];
        $query = $db->createQuery()
            ->select('COUNT(*) AS replies, MAX(id) AS last_id, MAX(created) AS last_date')
            ->select('MAX(CASE WHEN id = :solution THEN id ELSE 0 END) AS visible_solution')
            ->select('COUNT(CASE WHEN id < :before THEN 1 END) AS reply_index')
            ->from($db->quoteName('#__jtforum_posts'))
            ->where('topic_id = :topic AND state = 1')
            ->bind(':topic', $topicId, ParameterType::INTEGER)
            ->bind(':solution', $solution, ParameterType::INTEGER)
            ->bind(':before', $solution, ParameterType::INTEGER);
        $stats = $db->setQuery($query)->loadAssoc();
        $topic['accepted_post_id'] = (int) $stats['visible_solution'];
        $topic['solution_index'] = $topic['accepted_post_id'] ? (int) $stats['reply_index'] : null;
        $topic['total'] = 1 + (int) $stats['replies'];
        $topic['last_id'] = (int) $stats['last_id'];
        $topic['last_date'] = $stats['last_date'] ?? $topic['created'];

        return $topic;
    }

	/**
	 * Fetch one visible reply page and a single lookahead row.
	 *
	 * @param   int    $topicId     Topic identifier.
	 * @param   array  $categories  Visible category tree keyed by ID.
	 * @param   int    $offset      Number of visible replies to skip.
	 *
	 * @return  array
	 */
	public function getReplies(int $topicId, array $categories, int $offset): array
	{
		$this->getTopic($topicId, $categories);
		$db = $this->getDatabase();
		$query = $db->createQuery()
			->select($db->quoteName(['id', 'body', 'body_format', 'user_id', 'created']))
			->from($db->quoteName('#__jtforum_posts'))
			->where($db->quoteName('topic_id') . ' = :topic')
			->bind(':topic', $topicId, ParameterType::INTEGER)
			->where($db->quoteName('state') . ' = 1')
			->order($db->quoteName('id') . ' ASC');

		if ($offset > 0)
		{
			// Locate the page boundary using the topic/state/id index before fetching message bodies.
			$boundary = $db->createQuery()
				->select('id')
				->from($db->quoteName('#__jtforum_posts'))
				->where('topic_id = :thread AND state = 1')
				->order('id ASC')
				->setLimit(1, $offset - 1);
			$query->where('id > (' . $boundary . ')')
				->bind(':thread', $topicId, ParameterType::INTEGER);
		}

		return $db->setQuery($query, 0, self::REPLIES_PER_PAGE + 1)->loadAssocList();
	}

    public function getAuthors(array $records): array
    {
        $ids = array_values(array_unique(array_map('intval', array_merge(
            array_column($records, 'user_id'),
            array_filter(array_column($records, 'participant_id'))
        ))));

        if (!$ids) {
            return [];
        }

        $db = $this->getDatabase();
        $query = $db->createQuery()
            ->select($db->quoteName(['id', 'name']))
            ->from($db->quoteName('#__users'))
            ->whereIn($db->quoteName('id'), $ids, ParameterType::INTEGER);

        return $db->setQuery($query)->loadAssocList('id', 'name');
    }

    private function validatedText(array $data, string $key, int $maximum): string
    {
        $value = $data[$key] ?? null;

        if (!is_string($value) || !mb_check_encoding($value, 'UTF-8')) {
            throw new \InvalidArgumentException(Text::_('COM_JTFORUM_INVALID_MESSAGE'));
        }

        $value = trim($value);

        if ($value === '' || preg_match('/^[\s\p{Z}]*$/u', $value) === 1 || mb_strlen($value, 'UTF-8') > $maximum || str_contains($value, "\0")) {
            throw new \InvalidArgumentException(Text::_('COM_JTFORUM_INVALID_MESSAGE'));
        }

        return $value;
    }

    private function validatedBody(array $data): string
    {
        $value = $this->validatedText($data, 'body', 10000);

        try {
            $html = MessageHtml::sanitize($value);
        } catch (\InvalidArgumentException) {
            throw new \InvalidArgumentException(Text::_('COM_JTFORUM_INVALID_MESSAGE'));
        }

        $plain = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        if (preg_match('/^[\s\p{Z}]*$/u', $plain) === 1) {
            throw new \InvalidArgumentException(Text::_('COM_JTFORUM_INVALID_MESSAGE'));
        }

        return $html;
    }

    public function createTopic(int $categoryId, array $data, array $uploads = []): int
    {
        $categories = $this->getCategories();

        if (!isset($categories[$categoryId])) {
            throw new \RuntimeException(Text::_('COM_JTFORUM_CATEGORY_NOT_FOUND'), 404);
        }

        if (!$this->canPost($categoryId, 'forum.topic.create')) {
            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }

        $title = $this->validatedText($data, 'title', 180);
        $body = $this->validatedBody($data);
        if (!$this->getForm('topic')->validate(['title' => $title, 'body' => $body])) {
            throw new \InvalidArgumentException(Text::_('COM_JTFORUM_INVALID_MESSAGE'));
        }

        $record = (object) [
            'catid' => $categoryId,
            'user_id' => (int) $this->getCurrentUser()->id,
            'title' => $title,
            'body' => $body,
            'body_format' => 1,
            'created' => gmdate('Y-m-d H:i:s'),
            'state' => 1,
            'locked' => 0,
        ];
        $tags = $this->validateTags($categoryId, $data);
        $attachments = $this->validateAttachments($categoryId, $uploads);
        $db = $this->getDatabase();
        $createdFiles = [];
        $committing = false;
        $db->transactionStart();

        try {
            WritePolicy::check($db, (int) $this->getCurrentUser()->id);
			$category = $this->getCategories()[$categoryId] ?? null;

			if (!$category)
			{
                throw new \RuntimeException(Text::_('COM_JTFORUM_CATEGORY_NOT_FOUND'), 404);
            }

			if (!$this->canPost($categoryId, 'forum.topic.create'))
			{
				throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
			}

			$record->alias = TopicAlias::forSave($db, $categoryId, $data);
			$record->support_details = SupportFields::validate($category['support'], $data);
            $db->insertObject('#__jtforum_topics', $record, 'id');
            foreach ($tags as $tagId) {
                $relation = (object) ['topic_id' => (int) $record->id, 'tag_id' => $tagId];
                $db->insertObject('#__jtforum_topic_tags', $relation);
            }
            $this->storeAttachments((int) $record->id, 0, $attachments, $createdFiles);
            if ($tags) {
                Discovery::syncTags($db, (int) $record->id);
            }
            $this->enqueue((int) $record->id, 0, $categoryId);
            $committing = true;
            $db->transactionCommit();
        } catch (\Throwable $error) {
            $db->transactionRollback();
            if (!$committing) {
                foreach ($createdFiles as $key) {
                    AttachmentStorage::remove($key);
                }
            }
            throw $error;
        }


        Discovery::refresh((int) $record->id);

        return (int) $record->id;
    }

    /** @return array{id: int, offset: int} */
    public function createReply(int $topicId, array $data, array $uploads = []): array
    {
        $db = $this->getDatabase();
        $categories = $this->getCategories();
        $this->getTopic($topicId, $categories);
        $createdFiles = [];
        $committing = false;
        $db->transactionStart();

        try {
            WritePolicy::check($db, (int) $this->getCurrentUser()->id, $topicId);
            $categories = $this->getCategories();
            $topic = $this->getTopic($topicId, $categories);

            if ((int) $topic['locked'] || !$this->canPost((int) $topic['catid'], 'forum.reply.create')) {
                throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
            }

            $attachments = $this->validateAttachments((int) $topic['catid'], $uploads);
            $body = $this->validatedBody($data);
            if (!$this->getForm('reply')->validate(['body' => $body])) {
                throw new \InvalidArgumentException(Text::_('COM_JTFORUM_INVALID_MESSAGE'));
            }

            $record = (object) [
                'topic_id' => $topicId,
                'user_id' => (int) $this->getCurrentUser()->id,
                'body' => $body,
                'body_format' => 1,
                'created' => gmdate('Y-m-d H:i:s'),
                'state' => 1,
            ];
            $db->insertObject('#__jtforum_posts', $record, 'id');
            $this->storeAttachments($topicId, (int) $record->id, $attachments, $createdFiles);
            $postId = (int) $record->id;
            $this->enqueue($topicId, $postId, (int) $topic['catid']);
            // Count only earlier published replies, in the same transaction as the insert.
            $query = $db->createQuery()->select('COUNT(*)')->from($db->quoteName('#__jtforum_posts'))
                ->where('topic_id = :topic AND state = 1 AND id < :post')
                ->bind(':topic', $topicId, ParameterType::INTEGER)
                ->bind(':post', $postId, ParameterType::INTEGER);
            $before = (int) $db->setQuery($query)->loadResult();
            $committing = true;
            $db->transactionCommit();
        } catch (\Throwable $error) {
            $db->transactionRollback();
            if (!$committing) {
                foreach ($createdFiles as $key) {
                    AttachmentStorage::remove($key);
                }
            }
            throw $error;
        }

        return ['id' => $postId, 'offset' => intdiv($before, self::REPLIES_PER_PAGE) * self::REPLIES_PER_PAGE];
    }

    public function canEdit(array $topic, array $message): bool
    {
        $category = (int) $topic['catid'];

        return (int) $message['user_id'] > 0 && !(int) $topic['locked'] && ($this->canPost($category, 'core.edit')
            || ((int) $message['user_id'] === (int) $this->getCurrentUser()->id
                && $this->canPost($category, 'core.edit.own')));
    }

	/**
	 * Fingerprint only editable content, independent of likes, views and moderation flags.
	 *
	 * @param   array  $message  Stored topic or reply.
	 *
	 * @return  string
	 */
	public static function editRevision(array $message): string
	{
		$content = [
			(int) $message['id'],
			$message['title'] ?? null,
			$message['alias'] ?? null,
			$message['support_details'] ?? null,
			(int) $message['body_format'],
			$message['body'],
		];

		return hash('sha256', serialize($content));
	}

	/**
	 * Check the submitted revision after acquiring the write lock and checking permissions.
	 *
	 * @param   int    $id    Topic identifier.
	 * @param   int    $post  Reply identifier or zero for the opening post.
	 * @param   array  $data  Submitted fields and original revision.
	 *
	 * @return  void
	 */
	public function editMessage(int $id, int $post, array $data): void
	{
		$db = $this->getDatabase();
		$db->transactionStart();

		try
		{
			WritePolicy::check($db, (int) $this->getCurrentUser()->id, $id);
			$categories = $this->getCategories();
			$topic = $this->getTopic($id, $categories);
			$message = $topic;

			if ($post !== 0)
			{
				$query = $db->createQuery()->select('id, user_id, body, body_format')
					->from($db->quoteName('#__jtforum_posts'))
					->where('id = :post AND topic_id = :topic AND state = 1')
					->bind(':post', $post, ParameterType::INTEGER)->bind(':topic', $id, ParameterType::INTEGER);
				$message = $db->setQuery($query)->loadAssoc();
			}

			if (!$message || !$this->canEdit($topic, $message))
			{
				throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
			}

			$revision = $data['revision'] ?? null;

			if (!is_string($revision) || !hash_equals(self::editRevision($message), $revision))
			{
				throw new \InvalidArgumentException(Text::_('COM_JTFORUM_EDIT_CONFLICT'));
			}

			$values = ['body' => $this->validatedBody($data)];

			if (!$post)
			{
				$values['title'] = $this->validatedText($data, 'title', 180);
			}

			if (!$this->getForm($post ? 'reply' : 'topic')->validate($values))
			{
				throw new \InvalidArgumentException(Text::_('COM_JTFORUM_INVALID_MESSAGE'));
			}

			$change = (object) (['id' => $post ?: $id, 'body_format' => 1] + $values);

			if (!$post)
			{
				$fields = $categories[(int) $topic['catid']]['support'];
				$change->alias = TopicAlias::forSave($db, (int) $topic['catid'], $data, $topic);
				$change->support_details = SupportFields::validate($fields, $data, $topic);
			}

			$db->updateObject($post ? '#__jtforum_posts' : '#__jtforum_topics', $change, 'id', true);

			if (!$post)
			{
				Discovery::invalidate($db, $id);
				Discovery::syncTags($db, $id);
			}

			$audit = (object) [
				'topic_id' => $id, 'target_id' => $post, 'operation' => 'edit',
				'user_id' => (int) $this->getCurrentUser()->id, 'created' => gmdate('Y-m-d H:i:s'),
			];
			$db->insertObject('#__jtforum_audit', $audit);
			$db->transactionCommit();
		}
		catch (\Throwable $error)
		{
			$db->transactionRollback();
			throw $error;
		}

		if (!$post)
		{
			Discovery::refresh($id);
		}
	}

    public function getReactions(int $topicId, array $postIds): array
    {
        $db = $this->getDatabase();
        $userId = (int) $this->getCurrentUser()->id;
        $query = $db->createQuery()
            ->select($db->quoteName('post_id'))
            ->select('COUNT(*) AS ' . $db->quoteName('total'))
            ->select('MAX(CASE WHEN ' . $db->quoteName('user_id') . ' = :user THEN 1 ELSE 0 END) AS ' . $db->quoteName('liked'))
            ->from($db->quoteName('#__jtforum_likes'))
            ->where($db->quoteName('topic_id') . ' = :topic')
            ->bind(':user', $userId, ParameterType::INTEGER)
            ->bind(':topic', $topicId, ParameterType::INTEGER)
            ->whereIn($db->quoteName('post_id'), array_merge([0], array_map('intval', $postIds)), ParameterType::INTEGER)
            ->group($db->quoteName('post_id'));

        return $db->setQuery($query)->loadAssocList('post_id');
    }

    public function setReaction(int $topicId, int $postId, bool $liked): void
    {
        $db = $this->getDatabase();
        $topic = $this->getTopic($topicId, $this->getCategories());

        if (!$this->canPost((int) $topic['catid'], 'forum.react')) {
            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }

        $db->transactionStart();

        try {
            WritePolicy::check($db, (int) $this->getCurrentUser()->id, $topicId);
            $topic = $this->getTopic($topicId, $this->getCategories());

            if (!$this->canPost((int) $topic['catid'], 'forum.react')) {
                throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
            }

            if ($postId !== 0) {
                $query = $db->createQuery()
                    ->select($db->quoteName('id'))
                    ->from($db->quoteName('#__jtforum_posts'))
                    ->where($db->quoteName('topic_id') . ' = :topic')
                    ->where($db->quoteName('id') . ' = :post')
                    ->where($db->quoteName('state') . ' = 1')
                    ->bind(':topic', $topicId, ParameterType::INTEGER)
                    ->bind(':post', $postId, ParameterType::INTEGER);

                if (!$db->setQuery($query)->loadResult()) {
                    throw new \RuntimeException(Text::_('COM_JTFORUM_TOPIC_NOT_FOUND'), 404);
                }
            }

            $userId = (int) $this->getCurrentUser()->id;
            $query = $db->createQuery()
                ->delete($db->quoteName('#__jtforum_likes'))
                ->where($db->quoteName('topic_id') . ' = :topic')
                ->where($db->quoteName('post_id') . ' = :post')
                ->where($db->quoteName('user_id') . ' = :user')
                ->bind(':topic', $topicId, ParameterType::INTEGER)
                ->bind(':post', $postId, ParameterType::INTEGER)
                ->bind(':user', $userId, ParameterType::INTEGER);
            $db->setQuery($query)->execute();

            if ($liked) {
                $record = (object) [
                    'topic_id' => $topicId,
                    'post_id' => $postId,
                    'user_id' => $userId,
                ];
                $db->insertObject('#__jtforum_likes', $record);
            }

            $db->transactionCommit();
        } catch (\Throwable $error) {
            $db->transactionRollback();
            throw $error;
        }
    }

    public function isSubscribed(string $type, int $id): bool
    {
        $userId = (int) $this->getCurrentUser()->id;

        if ($userId <= 0) {
            return false;
        }

        $db = $this->getDatabase();
        $query = $db->createQuery()
            ->select('1')
            ->from($db->quoteName('#__jtforum_subscriptions'))
            ->where($db->quoteName('user_id') . ' = :user')
            ->where($db->quoteName('target_type') . ' = :type')
            ->where($db->quoteName('target_id') . ' = :id')
            ->bind(':user', $userId, ParameterType::INTEGER)
            ->bind(':type', $type)
            ->bind(':id', $id, ParameterType::INTEGER);

        return (bool) $db->setQuery($query)->loadResult();
    }

    public function setSubscription(string $type, int $id, bool $follow): void
    {
        $user = $this->getCurrentUser();
        if ($user->guest || $user->block || $id <= 0 || !in_array($type, ['topic', 'category'], true)) {
            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }

        $db = $this->getDatabase();
        $userId = (int) $user->id;
        $db->transactionStart();

        try {
            WritePolicy::check($db, (int) $this->getCurrentUser()->id);
            // Serialize a user's subscription mutations to preserve the unique key.
            $query = $db->createQuery()
                ->update($db->quoteName('#__users'))
                ->set($db->quoteName('id') . ' = ' . $db->quoteName('id'))
                ->where($db->quoteName('id') . ' = :user')
                ->bind(':user', $userId, ParameterType::INTEGER);
            $db->setQuery($query)->execute();

            if ($follow) {
                $categories = $this->getCategories();
                $categoryId = $type === 'topic' ? (int) $this->getTopic($id, $categories)['catid'] : $id;
                if (!isset($categories[$categoryId]) || !$this->canPost($categoryId, 'forum.subscribe')) {
                    throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
                }
                if ($this->isSubscribed($type, $id)) {
                    $db->transactionCommit();

                    return;
                }
            }

            $query = $db->createQuery()
                ->delete($db->quoteName('#__jtforum_subscriptions'))
                ->where($db->quoteName('user_id') . ' = :user')
                ->where($db->quoteName('target_type') . ' = :type')
                ->where($db->quoteName('target_id') . ' = :id')
                ->bind(':user', $userId, ParameterType::INTEGER)
                ->bind(':type', $type)
                ->bind(':id', $id, ParameterType::INTEGER);
            $db->setQuery($query)->execute();

            if ($follow) {
                $record = (object) ['user_id' => $userId, 'target_type' => $type, 'target_id' => $id];
                $db->insertObject('#__jtforum_subscriptions', $record);
            }

            $db->transactionCommit();
        } catch (\Throwable $error) {
            $db->transactionRollback();
            throw $error;
        }
    }

    public function reportMessage(int $topicId, int $postId, string $reason): void
    {
        if ($postId < 0 || !isset(ReportOptions::reasons()[$reason])) {
            throw new \RuntimeException(Text::_('COM_JTFORUM_INVALID_MESSAGE'), 400);
        }

        $db = $this->getDatabase();
        $topic = $this->getTopic($topicId, $this->getCategories());
        if (!$this->canPost((int) $topic['catid'], 'forum.report')) {
            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }

        $db->transactionStart();

        try {
            WritePolicy::check($db, (int) $this->getCurrentUser()->id, $topicId);
            $topic = $this->getTopic($topicId, $this->getCategories());
            if (!$this->canPost((int) $topic['catid'], 'forum.report')) {
                throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
            }

            if ($postId > 0) {
                $query = $db->createQuery()
                    ->select($db->quoteName('id'))
                    ->from($db->quoteName('#__jtforum_posts'))
                    ->where($db->quoteName('topic_id') . ' = :topic')
                    ->where($db->quoteName('id') . ' = :post')
                    ->where($db->quoteName('state') . ' = 1')
                    ->bind(':topic', $topicId, ParameterType::INTEGER)
                    ->bind(':post', $postId, ParameterType::INTEGER);
                if (!$db->setQuery($query)->loadResult()) {
                    throw new \RuntimeException(Text::_('COM_JTFORUM_TOPIC_NOT_FOUND'), 404);
                }
            }

            $userId = (int) $this->getCurrentUser()->id;
            $query = $db->createQuery()
                ->select('1')
                ->from($db->quoteName('#__jtforum_reports'))
                ->where($db->quoteName('topic_id') . ' = :topic')
                ->where($db->quoteName('post_id') . ' = :post')
                ->where($db->quoteName('user_id') . ' = :user')
                ->bind(':topic', $topicId, ParameterType::INTEGER)
                ->bind(':post', $postId, ParameterType::INTEGER)
                ->bind(':user', $userId, ParameterType::INTEGER);

            if (!$db->setQuery($query)->loadResult()) {
                $record = (object) [
                    'topic_id' => $topicId, 'post_id' => $postId, 'user_id' => $userId,
                    'reason' => $reason, 'created' => gmdate('Y-m-d H:i:s'), 'state' => 0,
                ];
                $db->insertObject('#__jtforum_reports', $record);
            }

            $db->transactionCommit();
        } catch (\Throwable $error) {
            $db->transactionRollback();
            throw $error;
        }
    }

    public function getMailPreference(string $type, int $id): bool
    {
        $userId = (int) $this->getCurrentUser()->id;
        if ($userId <= 0) {
            return false;
        }
        $db = $this->getDatabase();
        $query = $db->createQuery()
            ->select($db->quoteName('notify'))
            ->from($db->quoteName('#__jtforum_subscriptions'))
            ->where($db->quoteName('user_id') . ' = :user')
            ->where($db->quoteName('target_type') . ' = :type')
            ->where($db->quoteName('target_id') . ' = :id')
            ->bind(':user', $userId, ParameterType::INTEGER)
            ->bind(':type', $type)
            ->bind(':id', $id, ParameterType::INTEGER);

        return (int) $db->setQuery($query)->loadResult() === 1;
    }

    public function setMailPreference(string $type, int $id, bool $enabled): void
    {
        $user = $this->getCurrentUser();
        if ($user->guest || $user->block || $id <= 0 || !in_array($type, ['topic', 'category'], true)) {
            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }
        if ($enabled) {
            if (!(int) ComponentHelper::getParams('com_jtforum')->get('mail_notifications', 0)) {
                throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
            }
            $categories = $this->getCategories();
            $category = $type === 'topic' ? (int) $this->getTopic($id, $categories)['catid'] : $id;
            if (!isset($categories[$category]) || !$this->canPost($category, 'forum.subscribe')
                || !$this->isSubscribed($type, $id)) {
                throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
            }
        }
        $db = $this->getDatabase();
        $userId = (int) $user->id;
        $notify = $enabled ? 1 : 0;
        $query = $db->createQuery()
            ->update($db->quoteName('#__jtforum_subscriptions'))
            ->set($db->quoteName('notify') . ' = :notify')
            ->where($db->quoteName('user_id') . ' = :user')
            ->where($db->quoteName('target_type') . ' = :type')
            ->where($db->quoteName('target_id') . ' = :id')
            ->bind(':notify', $notify, ParameterType::INTEGER)
            ->bind(':user', $userId, ParameterType::INTEGER)
            ->bind(':type', $type)
            ->bind(':id', $id, ParameterType::INTEGER);
        $db->setQuery($query)->execute();
    }

    private function recipients(int $topic, int $category, int $post): \Joomla\Database\QueryInterface
    {
        $db = $this->getDatabase();
        $query = $db->createQuery()->select('DISTINCT user_id')->from($db->quoteName('#__jtforum_subscriptions'))
            ->where('notify = 1')->bind(':category', $category, ParameterType::INTEGER);
        $target = "(target_type = 'category' AND target_id = :category)";
        if ($post > 0) {
            $target .= " OR (target_type = 'topic' AND target_id = :topic)";
            $query->bind(':topic', $topic, ParameterType::INTEGER);
        }

        return $query->where('(' . $target . ')');
    }

    private function enqueue(int $topic, int $post, int $category): void
    {
        if (!ComponentHelper::getParams('com_jtforum')->get('mail_notifications', 0)) {
            return;
        }
        $db = $this->getDatabase();
        $author = (int) $this->getCurrentUser()->id;
        $query = $this->recipients($topic, $category, $post)
            ->where('user_id <> :author')->bind(':author', $author, ParameterType::INTEGER);
        $due = $db->quote(gmdate('Y-m-d H:i:s'));
        foreach (array_chunk($db->setQuery($query)->loadColumn(), 250) as $users) {
            $insert = $db->createQuery()->insert($db->quoteName('#__jtforum_queue'))
                ->columns($db->quoteName(['topic_id', 'post_id', 'user_id', 'next_try']));
            foreach ($users as $user) {
                $insert->values(sprintf('%d, %d, %d, %s', $topic, $post, (int) $user, $due));
            }
            $db->setQuery($insert)->execute();
        }
    }

    /** A conditional lease prevents concurrent workers sending the same batch. */
    public function deliverNotifications(): void
    {
        $db = $this->getDatabase();
        $now = gmdate('Y-m-d H:i:s');
        $query = $db->createQuery()->select('*')->from($db->quoteName('#__jtforum_queue'))
            ->where('next_try <= :now')->bind(':now', $now)->order('next_try ASC, id ASC');
        foreach ($db->setQuery($query, 0, 50)->loadObjectList() as $row) {
            $id = (int) $row->id;
            $attempt = (int) $row->attempts + 1;
            $next = gmdate('Y-m-d H:i:s', time() + 300 * (2 ** min(5, $attempt - 1)));
            $claim = $db->createQuery()->update($db->quoteName('#__jtforum_queue'))
                ->set('next_try = :next')->set('attempts = attempts + 1')
                ->where('id = :id AND next_try <= :now')
                ->bind(':next', $next)->bind(':now', $now)->bind(':id', $id, ParameterType::INTEGER);
            $db->setQuery($claim)->execute();
            if ($db->getAffectedRows() !== 1) {
                continue;
            }
            try {
                $this->deliver((int) $row->topic_id, (int) $row->post_id, (int) $row->user_id);
            } catch (\Throwable $error) {
                Log::add('Forum delivery failed, attempt ' . $attempt, Log::WARNING, 'com_jtforum');
                if ($attempt < 5) {
                    continue;
                }
            }
            $delete = $db->createQuery()->delete($db->quoteName('#__jtforum_queue'))
                ->where('id = :id AND next_try = :next')->bind(':id', $id, ParameterType::INTEGER)->bind(':next', $next);
            $db->setQuery($delete)->execute();
        }
    }

    private function deliver(int $topic, int $post, int $recipient): void
    {
        if (!ComponentHelper::getParams('com_jtforum')->get('mail_notifications', 0)) {
            return;
        }
        $db = $this->getDatabase();
        $user = $this->getUserFactory()->loadUserById($recipient);
        if (!$user->id || $user->guest || $user->block || !$user->email || !$user->authorise('core.login.site')) {
            return;
        }
        $query = $db->createQuery()->select('catid')->from($db->quoteName('#__jtforum_topics'))
            ->where('id = :topic AND state = 1')->bind(':topic', $topic, ParameterType::INTEGER);
        $category = (int) $db->setQuery($query)->loadResult();
        if (!$category || !$user->authorise('forum.subscribe', 'com_jtforum.category.' . $category)
            || !isset($this->getCategoriesFor($user)[$category])) {
            return;
        }
        if ($post) {
            $query = $db->createQuery()->select('id')->from($db->quoteName('#__jtforum_posts'))
                ->where('id = :post AND topic_id = :topic AND state = 1')
                ->bind(':post', $post, ParameterType::INTEGER)->bind(':topic', $topic, ParameterType::INTEGER);
            if (!$db->setQuery($query)->loadResult()) {
                return;
            }
        }
        $query = $this->recipients($topic, $category, $post)
            ->where('user_id = :user')->bind(':user', $recipient, ParameterType::INTEGER);
        if (!$db->setQuery($query)->loadResult()) {
            return;
        }
        // Scheduled tasks run outside the recipient's site language context.
        $language = 'en-GB';
        foreach ([$user->getParam('language'), ComponentHelper::getParams('com_languages')->get('site')] as $tag) {
            if (LanguageHelper::isValidTag($tag) && is_file(JPATH_ADMINISTRATOR . "/language/$tag/com_jtforum.ini")) {
                $language = $tag;
                break;
            }
        }
        $mail = new MailTemplate(
            'com_jtforum.notification',
            $language,
            $this->getMailerFactory()->createMailer(),
            $this->getLanguageFactory(),
            $db
        );
        $mail->addRecipient($user->email);
        if (!$mail->send()) {
            throw new \RuntimeException('Mail delivery failed');
        }
    }

    private function validateAttachments(int $categoryId, array $uploads): array
    {
        $uploads = array_filter($uploads, static fn ($file) => !is_array($file) || ($file['error'] ?? null) !== UPLOAD_ERR_NO_FILE);
        if (!$uploads) {
            return [];
        }
        if (!AttachmentPolicy::enabled() || !$this->canPost($categoryId, 'forum.attachment.upload')) {
            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }

        return AttachmentPolicy::validateUploads($uploads);
    }

    private function storeAttachments(int $topicId, int $postId, array $files, array &$createdFiles): void
    {
        $db = $this->getDatabase();
        WritePolicy::checkQuota($db, $files);
        foreach ($files as $file) {
            try {
                $key = AttachmentStorage::write($file['bytes'], $file['size_bytes'], $file['digest']);
            } catch (\RuntimeException $error) {
                throw new \InvalidArgumentException(Text::_('COM_JTFORUM_STORAGE_UNAVAILABLE'), 0, $error);
            }
            $createdFiles[] = $key;
            unset($file['bytes']);
            $record = (object) ($file + [
                'storage_key' => $key, 'payload' => '',
                'topic_id' => $topicId, 'post_id' => $postId, 'created' => gmdate('Y-m-d H:i:s'),
            ]);
            $db->insertObject('#__jtforum_attachments', $record);
        }
    }

    public function getAttachments(int $topicId, array $postIds): array
    {
        $topic = $this->getTopic($topicId, $this->getCategories());
        if (!AttachmentPolicy::enabled() || !$this->canPost((int) $topic['catid'], 'forum.attachment.download')) {
            return [];
        }
        $db = $this->getDatabase();
        $query = $db->createQuery()
            ->select($db->quoteName(['a.id', 'a.post_id', 'a.name', 'a.mime', 'a.size_bytes']))
            ->from($db->quoteName('#__jtforum_attachments', 'a'))
            ->where('(a.post_id = 0 OR EXISTS (SELECT 1 FROM #__jtforum_posts p
                WHERE p.topic_id = a.topic_id AND p.id = a.post_id AND p.state = 1))')
            ->where($db->quoteName('topic_id') . ' = :topic')
            ->bind(':topic', $topicId, ParameterType::INTEGER)
            ->whereIn($db->quoteName('post_id'), array_merge([0], array_map('intval', $postIds)), ParameterType::INTEGER)
            ->order($db->quoteName('id') . ' ASC');
        $result = [];
        foreach ($db->setQuery($query)->loadAssocList() as $row) {
            $result[(int) $row['post_id']][] = $row;
        }

        return $result;
    }

    public function getDownload(int $id): array
    {
        if ($id <= 0 || !AttachmentPolicy::enabled()) {
            throw new \RuntimeException(Text::_('COM_JTFORUM_ATTACHMENT_NOT_FOUND'), 404);
        }
        $db = $this->getDatabase();
        // Resolve metadata first; never load the payload before the ACL checks.
        $query = $db->createQuery()
            ->select($db->quoteName(['id', 'topic_id', 'post_id', 'name', 'mime', 'size_bytes', 'digest', 'storage_key']))
            ->from($db->quoteName('#__jtforum_attachments'))
            ->where($db->quoteName('id') . ' = :id')
            ->bind(':id', $id, ParameterType::INTEGER);
        $record = $db->setQuery($query)->loadAssoc();
        if (!$record) {
            throw new \RuntimeException(Text::_('COM_JTFORUM_ATTACHMENT_NOT_FOUND'), 404);
        }
        $topicId = (int) $record['topic_id'];
        $topic = $this->getTopic($topicId, $this->getCategories());
        if (!$this->canPost((int) $topic['catid'], 'forum.attachment.download')) {
            throw new \RuntimeException(Text::_('COM_JTFORUM_ATTACHMENT_NOT_FOUND'), 404);
        }
        $postId = (int) $record['post_id'];
        if ($postId > 0) {
            $query = $db->createQuery()
                ->select($db->quoteName('id'))
                ->from($db->quoteName('#__jtforum_posts'))
                ->where($db->quoteName('id') . ' = :post')
                ->where($db->quoteName('topic_id') . ' = :topic')
                ->where($db->quoteName('state') . ' = 1')
                ->bind(':post', $postId, ParameterType::INTEGER)
                ->bind(':topic', $topicId, ParameterType::INTEGER);
            if (!$db->setQuery($query)->loadResult()) {
                throw new \RuntimeException(Text::_('COM_JTFORUM_ATTACHMENT_NOT_FOUND'), 404);
            }
        }
        if ((int) $record['size_bytes'] < 1 || (int) $record['size_bytes'] > 1048576) {
            throw new \RuntimeException(Text::_('COM_JTFORUM_ATTACHMENT_NOT_FOUND'), 404);
        }
        try {
            if ($record['storage_key'] !== '') {
                $bytes = AttachmentStorage::read($record['storage_key'], (int) $record['size_bytes'], $record['digest']);
            } else {
                $query = $db->createQuery()
                    ->select($db->quoteName('payload'))
                    ->from($db->quoteName('#__jtforum_attachments'))
                    ->where($db->quoteName('id') . ' = :id')
                    ->where($db->quoteName('storage_key') . ' = ' . $db->quote(''))
                    ->bind(':id', $id, ParameterType::INTEGER);
                $bytes = AttachmentStorage::readLegacy((string) $db->setQuery($query)->loadResult(), (int) $record['size_bytes'], $record['digest']);
            }
        } catch (\RuntimeException $error) {
            throw new \RuntimeException(Text::_('COM_JTFORUM_ATTACHMENT_NOT_FOUND'), 404);
        }

        return ['name' => $record['name'], 'mime' => $record['mime'], 'bytes' => $bytes];
    }
}
