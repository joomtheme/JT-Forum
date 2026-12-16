<?php

/**
 * @package     JTForum
 * @copyright   (C) 2026 Joomla! Türkiye
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

namespace JoomlaTR\Plugin\Content\Jtforumguard\Extension;

use Joomla\CMS\Event\Model\BeforeDeleteEvent;
use Joomla\CMS\Event\Model\AfterSaveEvent;
use Joomla\CMS\Event\Model\AfterCategoryChangeStateEvent;
use JoomlaTR\Component\JtForum\Administrator\Helper\Discovery;
use JoomlaTR\Component\JtForum\Administrator\Helper\TopicAlias;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\Database\DatabaseAwareInterface;
use Joomla\Database\DatabaseAwareTrait;
use Joomla\Database\ParameterType;
use Joomla\Event\SubscriberInterface;

\defined('_JEXEC') or die;

final class Jtforumguard extends CMSPlugin implements SubscriberInterface, DatabaseAwareInterface
{
    use DatabaseAwareTrait;

    protected $autoloadLanguage = true;

    public static function getSubscribedEvents(): array
    {
        return [
            'onContentBeforeDelete' => 'onContentBeforeDelete',
            'onContentAfterSave' => 'afterSave',
            'onCategoryChangeState' => 'categoryState',
        ];
    }

    public function afterSave(AfterSaveEvent $event): void
    {
        if ($event->getContext() === 'com_categories.category' && $event->getItem()->extension === 'com_jtforum') {
            $category = $event->getItem();
            TopicAlias::reserveChild($this->getDatabase(), (int) $category->parent_id, (string) $category->alias);
            Discovery::categoriesChanged($this->getDatabase(), [(int) $category->id]);
        }
    }

    public function categoryState(AfterCategoryChangeStateEvent $event): void
    {
        if ($event->getExtension() === 'com_jtforum') {
            Discovery::categoriesChanged($this->getDatabase(), $event->getPks());
        }
    }

    public function onContentBeforeDelete(BeforeDeleteEvent $event): void
    {
        if ($event->getContext() !== 'com_categories.category') {
            return;
        }

        $category = $event->getItem();
        if ($category->get('extension') !== 'com_jtforum') {
            return;
        }

        try {
            $left = (int) $category->get('lft');
            $right = (int) $category->get('rgt');
            if ($left < 1 || $right <= $left) {
                throw new \RuntimeException('Invalid category bounds');
            }
            $db = $this->getDatabase();
            $query = $db->createQuery()
                ->select('COUNT(*)')
                ->from($db->quoteName('#__jtforum_topics', 't'))
                ->join('INNER', $db->quoteName('#__categories', 'c')
                    . ' ON ' . $db->quoteName('c.id') . ' = ' . $db->quoteName('t.catid'))
                ->where($db->quoteName('c.lft') . ' >= :left')
                ->where($db->quoteName('c.rgt') . ' <= :right')
                ->bind(':left', $left, ParameterType::INTEGER)
                ->bind(':right', $right, ParameterType::INTEGER);
            $count = (int) $db->setQuery($query)->loadResult();
            if ($count > 0) {
                $this->getApplication()->enqueueMessage(Text::_('PLG_CONTENT_JTFORUMGUARD_BLOCKED'), 'warning');
                $event->addResult(false);

                return;
            }
            $event->addResult(true);
        } catch (\Throwable $error) {
            $this->getApplication()->enqueueMessage(Text::_('PLG_CONTENT_JTFORUMGUARD_ERROR'), 'error');
            $event->addResult(false);
        }
    }
}
