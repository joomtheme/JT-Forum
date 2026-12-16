<?php

/**
 * @package     JTForum
 * @copyright   (C) 2026 Joomla! Türkiye
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

namespace JoomlaTR\Component\JtForum\Administrator\Controller;

use JoomlaTR\Component\JtForum\Site\Service\DiscussionDraft;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\MVC\View\ViewInterface;

\defined('_JEXEC') or die;

/**
 * Resolve native moderation list filters, pagination and edit state.
 */
final class DisplayController extends BaseController
{
    protected $default_view = 'dashboard';

    protected function prepareViewModel(ViewInterface $view): void
    {
        parent::prepareViewModel($view);

        if ($view->getName() === 'moderation') {
            $input = $this->app->getInput();
            /** @var \JoomlaTR\Component\JtForum\Administrator\Model\ModerationModel $model */
            $model = $view->getModel();
            $topic = $input->getInt('topicid', 0);
            $model->setState('moderation.topic', $topic);
            if ($topic) {
                $edit = $input->getInt('editpost', -1);
                $model->setState('moderation.edit', $edit);
                if ($edit >= 0 && ($key = $input->getCmd('draft'))) {
                    /** @var \Joomla\CMS\Application\AdministratorApplication $app */
                    $app = $this->app;
                    $model->setState('moderation.draft', DiscussionDraft::take(
                        $app->getSession(), $key, (int) $app->getIdentity()->id, $topic, 0, $edit
                    ));
                }
                $model->setState('moderation.editor', $this->getModel('Forum', 'Site', ['ignore_request' => true]));
                $model->setState('moderation.offset', max(0, min(100000, $input->getInt('limitstart', $input->getInt('start', 0)))));

                return;
            }

            /** @var \Joomla\CMS\Application\AdministratorApplication $app */
            $app = $this->app;
            $filters = (array) $app->getUserStateFromRequest('com_jtforum.moderation.filter', 'filter', [], 'array');
            $list = (array) $app->getUserStateFromRequest('com_jtforum.moderation.list', 'list', [], 'array');
            $search = is_string($filters['search'] ?? null) ? mb_substr(trim($filters['search']), 0, 180) : '';
            $reports = ($filters['reports'] ?? '') === '1' ? '1' : '';
            $state = is_scalar($filters['state'] ?? null) ? (string) $filters['state'] : '';
            $category = is_scalar($filters['category'] ?? null) ? max(0, (int) $filters['category']) : 0;
            $order = is_string($list['fullordering'] ?? null) ? $list['fullordering'] : 'reports';
            $limit = is_scalar($list['limit'] ?? null) ? (int) $list['limit'] : 30;
            $model->setState('moderation.filters', [
                'search' => $search,
                'reports' => $reports,
                'state' => in_array($state, ['0', '1'], true) ? $state : '',
                'category' => $category ?: '',
            ]);
            $model->setState('moderation.list', [
                'fullordering' => $model->validatedOrder($order),
                'limit' => in_array($limit, [10, 20, 30, 50, 100], true) ? $limit : 30,
            ]);
            $model->setState('moderation.offset', max(0, min(100000, $input->getInt('limitstart', 0))));
        }
    }
}
