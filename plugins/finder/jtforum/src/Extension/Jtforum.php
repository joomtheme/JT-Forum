<?php

/**
 * @package     JTForum
 * @copyright   (C) 2026 Joomla! Türkiye
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

namespace JoomlaTR\Plugin\Finder\Jtforum\Extension;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\Component\Finder\Administrator\Indexer\Adapter;
use Joomla\Component\Finder\Administrator\Indexer\Result;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Joomla\Event\SubscriberInterface;
use JoomlaTR\Component\JtForum\Administrator\Helper\Discovery;

\defined('_JEXEC') or die;

/** Never index messages, replies, author information, filenames or restricted titles. */
final class Jtforum extends Adapter implements SubscriberInterface
{
    protected $context = 'Jtforum';
    protected $extension = 'com_jtforum';
    protected $layout = 'forum';
    protected $type_title = 'JT Forum';
    protected $table = '#__jtforum_topics';

    public function __construct(array $config, DatabaseInterface $db)
    {
        $this->db = $db;
        parent::__construct($config);
    }

    public function refreshTopic(int $id): void
    {
        $item = $this->getItem($id);
        if (empty($item->id)) {
            Discovery::invalidate($this->db, $id);

            return;
        }
        $this->index($item);
    }

    protected function setup()
    {
        return true;
    }

    protected function getUrl($id, $extension, $view)
    {
        return Discovery::URL . $id;
    }

    protected function getListQuery($query = null)
    {
        $list = Discovery::topics($this->db);
        if (!ComponentHelper::isEnabled($this->extension) || !PluginHelper::isEnabled('content', 'jtforumguard')) {
            $list->where('1 = 0');
        }

        return $list;
    }

    protected function index(Result $item): bool
    {
        $id = (int) $item->getElement('id');
        $query = $this->getListQuery()->where('a.id = :id')->bind(':id', $id, ParameterType::INTEGER);
        $current = $this->db->setQuery($query)->loadObject();
        if (!$current) {
            Discovery::invalidate($this->db, $id);

            return false;
        }
        $item->title = $current->title;
        // Finder can retain apostrophe suffixes in a single token. Index both
        // spellings of dotted I without changing the displayed public title.
        preg_match_all("~(?<![\\p{L}\\p{N}])([\\p{L}\\p{N}]+)['’]\\p{L}+~u", $current->title, $matches);
        $roots = array_unique(array_merge($matches[1], str_replace('İ', 'i', $matches[1])));
        $item->setElement('subtitle', implode(' ', $roots));
        $item->setLanguage();
        $item->setElement('context', 'com_jtforum.topic');
        $item->url = Discovery::URL . $id;
        $item->route = $item->url;
        $item->addTaxonomy('Type', $this->type_title);
        $this->indexer->index($item);

        return true;
    }
}
