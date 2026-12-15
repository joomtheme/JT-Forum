<?php

/**
 * @package     JTForum
 * @copyright   (C) 2026 Joomla! Türkiye
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

namespace JoomlaTR\Component\JtForum\Administrator\Helper;

use Joomla\Component\Finder\Administrator\Indexer\Indexer;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\QueryInterface;
use Joomla\Database\ParameterType;
use Joomla\CMS\Factory;
use Joomla\CMS\Log\Log;
use Joomla\CMS\Table\CoreContent;
use Joomla\CMS\Table\Table;
use Joomla\CMS\Helper\TagsHelper;
use Joomla\CMS\Plugin\PluginHelper;

\defined('_JEXEC') or die;

final class Discovery
{
    public const URL = 'index.php?option=com_jtforum&view=forum&topicid=';

    /** Only public, language-neutral paths qualify for cross-client discovery. */
    public static function topics(DatabaseInterface $db): QueryInterface
    {
        $ancestors = $db->createQuery()->select('1')->from($db->quoteName('#__categories', 'p'))
            ->where('p.lft <= c.lft AND p.rgt >= c.rgt AND p.id > 1')
            ->where("(p.published <> 1 OR p.access <> 1 OR p.language <> '*' OR p.extension <> 'com_jtforum')");
        return $db->createQuery()->select('a.id, a.title, a.state, a.catid, a.created, c.access, c.language')
            ->from($db->quoteName('#__jtforum_topics', 'a'))
            ->join('INNER', $db->quoteName('#__categories', 'c') . ' ON c.id = a.catid')
            ->where('a.state = 1 AND a.user_id > 0 AND c.id > 1')
            ->where("c.extension = 'com_jtforum' AND c.published = 1 AND c.access = 1 AND c.language = '*'")
            ->where('NOT EXISTS (' . $ancestors . ')')
            ->order('a.id ASC');
    }

    /** Index after commit only. A failed refresh must not turn a saved post into a retry. */
    public static function refresh(int $id): void
    {
        try {
            if (PluginHelper::isEnabled('finder', 'jtforum')) {
                $finder = Factory::getApplication()->bootPlugin('jtforum', 'finder');
                if (!$finder instanceof \JoomlaTR\Plugin\Finder\Jtforum\Extension\Jtforum) {
                    throw new \RuntimeException('Finder adapter unavailable');
                }
                $finder->refreshTopic($id);
            }
        } catch (\Throwable $error) {
            Log::add('JT Forum search refresh failed. Run finder:index.', Log::WARNING, 'com_jtforum');
        }
    }

    /** Purge the affected subtrees before rebuilding eligible public metadata. */
    public static function categoriesChanged(DatabaseInterface $db, array $ids): void
    {
        $ids = array_values(array_filter(array_map('intval', $ids), static fn ($id) => $id > 1));
        if (!$ids) {
            return;
        }
        $query = $db->createQuery()->select('DISTINCT a.id')->from($db->quoteName('#__jtforum_topics', 'a'))
            ->join('INNER', $db->quoteName('#__categories', 'c') . ' ON c.id = a.catid')
            ->join('INNER', $db->quoteName('#__categories', 'p') . ' ON p.lft <= c.lft AND p.rgt >= c.rgt')
            ->whereIn('p.id', $ids, ParameterType::INTEGER);
        $topics = array_map('intval', $db->setQuery($query)->loadColumn());
        foreach ($topics as $id) {
            self::invalidate($db, $id);
        }
        foreach ($topics as $id) {
            self::syncTags($db, $id);
            self::refresh($id);
        }
    }

    public static function syncTags(DatabaseInterface $db, int $id): void
    {
        if (!PluginHelper::isEnabled('content', 'jtforumguard')) {
            return;
        }
        $query = self::topics($db)->where('a.id = :id')->bind(':id', $id, ParameterType::INTEGER);
        $topic = $db->setQuery($query)->loadObject();
        if (!$topic) {
            return;
        }
        $query = $db->createQuery()->select('m.tag_id')->from($db->quoteName('#__jtforum_topic_tags', 'm'))
            ->join('INNER', $db->quoteName('#__tags', 't') . ' ON t.id = m.tag_id')
            ->where('m.topic_id = :id')->bind(':id', $id, ParameterType::INTEGER)
            ->where("t.published = 1 AND t.access = 1 AND t.language = '*'")
            ->where("NOT EXISTS (SELECT 1 FROM #__tags p WHERE p.lft < t.lft AND p.rgt > t.rgt
                AND p.id > 1 AND (p.access <> 1 OR p.published <> 1 OR p.language <> '*'))");
        $tags = $db->setQuery($query)->loadColumn();
        if (!$tags) {
            return;
        }
        $alias = 'com_jtforum.forum';
        $type = $db->createQuery()->select('type_id')->from($db->quoteName('#__content_types'))
            ->where('type_alias = :alias')->bind(':alias', $alias);
        $typeId = (int) $db->setQuery($type)->loadResult();
        $content = new CoreContent($db);
        $content->load(['core_content_item_id' => $id, 'core_type_alias' => $alias]);
        if (!$typeId || !$content->save([
            'core_content_item_id' => $id, 'core_type_alias' => $alias, 'core_type_id' => $typeId,
            'core_title' => $topic->title, 'core_alias' => 'topic-' . $id, 'core_language' => '*',
            'core_access' => 1, 'core_state' => 1, 'core_created_time' => $topic->created,
            'core_metadata' => '{}', 'core_body' => '', 'core_params' => '{}',
        ])) {
            throw new \RuntimeException('Cannot save public tag metadata');
        }
        $table = new class ('#__jtforum_topics', 'id', $db) extends Table {
        };
        $table->id = $id;
        $helper = new TagsHelper();
        $helper->typeAlias = $alias;
        $helper->tagItem($content->core_content_id, $table, $tags, true);
    }

    public static function invalidate(DatabaseInterface $db, ?int $topic = null): void
    {
        foreach (['contentitem_tag_map' => '', 'ucm_content' => 'core_'] as $table => $prefix) {
            $delete = $db->createQuery()->delete($db->quoteName('#__' . $table))
                ->where($prefix . "type_alias = 'com_jtforum.forum'");
            if ($topic !== null) {
                $delete->where($prefix . 'content_item_id = :id')->bind(':id', $topic, ParameterType::INTEGER);
            }
            $db->setQuery($delete)->execute();
        }
        $url = self::URL . ($topic ?? '%');
        $query = $db->createQuery()->select('link_id, url')->from($db->quoteName('#__finder_links'))
            ->where($topic === null ? 'url LIKE :url' : 'url = :url')->bind(':url', $url);
        foreach ($db->setQuery($query)->loadObjectList() as $link) {
            if (str_starts_with($link->url, self::URL)) {
                (new Indexer($db))->remove((int) $link->link_id);
            }
        }
    }
}
