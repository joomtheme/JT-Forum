<?php

/**
 * @package     JTForum
 * @copyright   (C) 2026 Joomla! Türkiye
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

namespace JoomlaTR\Component\JtForum\Administrator\Controller;

use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Router\Route;

\defined('_JEXEC') or die;

final class StorageController extends BaseController
{
    public function migrate(): void
    {
        if ($this->app->getInput()->getMethod() !== 'POST' || !$this->checkToken('post', false)) {
            throw new \RuntimeException(Text::_('JINVALID_TOKEN'), 403);
        }
        $user = $this->app->getIdentity();
        if (!$user || $user->guest || $user->block || !$user->authorise('core.admin', 'com_jtforum')) {
            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }
        $url = Route::_('index.php?option=com_jtforum&view=dashboard', false);
        try {
            /** @var \JoomlaTR\Component\JtForum\Administrator\Model\DashboardModel $model */
            $model = $this->getModel('Dashboard', 'Administrator');
            $count = $model->migrateAttachments();
            $this->setRedirect($url, Text::sprintf('COM_JTFORUM_MIGRATION_DONE', $count));
        } catch (\Throwable $error) {
            // Avoid exposing filesystem paths or database details.
            $this->setRedirect($url, Text::_('COM_JTFORUM_STORAGE_UNAVAILABLE'), 'warning');
        }
    }
}
