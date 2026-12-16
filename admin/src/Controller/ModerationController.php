<?php

/**
 * @package     JTForum
 * @copyright   (C) 2026 Joomla! Türkiye
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

namespace JoomlaTR\Component\JtForum\Administrator\Controller;

use JoomlaTR\Component\JtForum\Site\Service\DiscussionDraft;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Router\Route;

\defined('_JEXEC') or die;

final class ModerationController extends BaseController
{
    public function applyEdit(): void
    {
        $this->finishEdit(true, true);
    }

    public function save(): void
    {
        $this->finishEdit(true);
    }

    public function cancel(): void
    {
        $this->finishEdit(false);
    }

    private function finishEdit(bool $save, bool $stay = false): void
    {
        $input = $this->app->getInput();
        if ($input->getMethod() !== 'POST' || !$this->checkToken('post', false)) {
            throw new \RuntimeException(Text::_('JINVALID_TOKEN'), 403);
        }
        $id = $input->post->getInt('topicid');
        $post = $input->post->getInt('postid', -1);
        /** @var \JoomlaTR\Component\JtForum\Administrator\Model\ModerationModel $model */
        $model = $this->getModel('Moderation', 'Administrator');
        $model->getTopic($id);
        $url = 'index.php?option=com_jtforum&view=moderation&topicid=' . $id
            . '&start=' . max(0, $input->post->getInt('start', 0));
        if ($save) {
            $values = $input->post->get('jform', [], 'raw');
            if (!is_array($values) || $post < 0) {
                throw new \RuntimeException(Text::_('COM_JTFORUM_MOD_INVALID'), 400);
            }
            /** @var \JoomlaTR\Component\JtForum\Site\Model\ForumModel $editor */
            $editor = $this->getModel('Forum', 'Site', ['ignore_request' => true]);
            $editor->setCurrentUser($this->app->getIdentity());
            try {
                $editor->editMessage($id, $post, $values);
            } catch (\InvalidArgumentException $error) {
                /** @var \Joomla\CMS\Application\AdministratorApplication $app */
                $app = $this->app;
                $key = DiscussionDraft::save($app->getSession(), (int) $app->getIdentity()->id, $id, 0, $post, $values);
                $this->setRedirect(Route::_($url . '&editpost=' . $post . '&draft=' . $key, false), $error->getMessage(), 'warning');

                return;
            }
        }
        if ($stay) {
            $url .= '&editpost=' . $post;
        }
        $this->setRedirect(Route::_($url, false), $save ? Text::_('COM_JTFORUM_MOD_SAVED') : null);
    }

    public function publish(): void
    {
        $this->bulk('publish');
    }

    public function unpublish(): void
    {
        $this->bulk('unpublish');
    }

    public function pin(): void
    {
        $this->bulk('pin');
    }

    public function unpin(): void
    {
        $this->bulk('unpin');
    }

    public function lock(): void
    {
        $this->bulk('lock');
    }

    public function unlock(): void
    {
        $this->bulk('unlock');
    }

    private function bulk(string $action): void
    {
        $input = $this->app->getInput();
        if ($input->getMethod() !== 'POST' || !$this->checkToken('post', false)) {
            throw new \RuntimeException(Text::_('JINVALID_TOKEN'), 403);
        }
        $ids = $input->post->get('cid', [], 'array');
        if (!$ids || count($ids) > 100) {
            throw new \RuntimeException(Text::_('COM_JTFORUM_MOD_INVALID'), 400);
        }
        foreach ($ids as $id) {
            if (!is_scalar($id) || !ctype_digit((string) $id) || (int) $id <= 0) {
                throw new \RuntimeException(Text::_('COM_JTFORUM_MOD_INVALID'), 400);
            }
        }
        $ids = array_unique(array_map('intval', $ids));
        /** @var \JoomlaTR\Component\JtForum\Administrator\Model\ModerationModel $model */
        $model = $this->getModel('Moderation', 'Administrator');
        $saved = 0;
        foreach ($ids as $id) {
            try {
                $model->moderate($id, 0, $action);
                $saved++;
            } catch (\RuntimeException $error) {
                if (!in_array($error->getCode(), [403, 404], true)) {
                    throw $error;
                }
            }
        }
        $this->setRedirect(
            Route::_('index.php?option=com_jtforum&view=moderation', false),
            Text::sprintf('COM_JTFORUM_MOD_RESULT', $saved, count($ids) - $saved),
            $saved === count($ids) ? 'message' : 'warning'
        );
    }

    public function apply(): void
    {
        $input = $this->app->getInput();

        if ($input->getMethod() !== 'POST') {
            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 405);
        }

        if (!$this->checkToken('post', false)) {
            throw new \RuntimeException(Text::_('JINVALID_TOKEN'), 403);
        }

        $post = $input->post;
        $id = $post->getInt('topicid', 0);
        $action = $post->getCmd('action', '');
        if (in_array($action, ['delete_topic', 'delete_reply', 'remove_attachment'], true)
            && $post->getInt('confirm') !== 1) {
            throw new \RuntimeException(Text::_('COM_JTFORUM_MOD_INVALID'), 400);
        }
        /** @var \JoomlaTR\Component\JtForum\Administrator\Model\ModerationModel $model */
        $model = $this->getModel('Moderation', 'Administrator');
        $model->moderate(
            $id,
            $post->getInt('postid', 0),
            $action
        );
        $this->setRedirect(
            Route::_('index.php?option=com_jtforum&view=moderation' . ($action === 'delete_topic' ? '' : '&topicid=' . $id
                . '&start=' . max(0, $post->getInt('start', 0))), false),
            Text::_('COM_JTFORUM_MOD_SAVED')
        );
    }
}
