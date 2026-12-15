<?php

/**
 * @package     JTForum
 * @copyright   (C) 2026 Joomla! Türkiye
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

namespace JoomlaTR\Plugin\Task\Jtforum\Extension;

use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\Component\Scheduler\Administrator\Event\ExecuteTaskEvent;
use Joomla\Component\Scheduler\Administrator\Task\Status;
use Joomla\Component\Scheduler\Administrator\Traits\TaskPluginTrait;
use Joomla\Database\DatabaseAwareInterface;
use Joomla\Database\DatabaseAwareTrait;
use Joomla\Event\SubscriberInterface;
use JoomlaTR\Component\JtForum\Administrator\Helper\AttachmentStorage;

\defined('_JEXEC') or die;

final class Jtforum extends CMSPlugin implements SubscriberInterface, DatabaseAwareInterface
{
    use DatabaseAwareTrait;
    use TaskPluginTrait;

    private const TASKS_MAP = [
        'jtforum.maintenance' => ['langConstPrefix' => 'PLG_TASK_JTFORUM', 'method' => 'maintain'],
    ];

    public static function getSubscribedEvents(): array
    {
        return [
            'onTaskOptionsList' => 'advertiseRoutines',
            'onExecuteTask' => 'standardRoutineHandler',
            'onContentPrepareForm' => 'enhanceTaskItemForm',
        ];
    }

    private function maintain(ExecuteTaskEvent $event): int
    {
        $this->getApplication()->getLanguage()->load('com_jtforum', JPATH_ADMINISTRATOR);
        $component = $this->getApplication()->bootComponent('com_jtforum');
        if (!$component instanceof \JoomlaTR\Component\JtForum\Administrator\Extension\JtForumComponent) {
            return Status::KNOCKOUT;
        }
        /** @var \JoomlaTR\Component\JtForum\Site\Model\ForumModel $model */
        $model = $component->getMVCFactory()
            ->createModel('Forum', 'Site', ['ignore_request' => true]);
        $model->deliverNotifications();
        return AttachmentStorage::cleanup($this->getDatabase()) ? Status::OK : Status::KNOCKOUT;
    }
}
