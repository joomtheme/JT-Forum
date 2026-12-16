<?php

/**
 * @package     JTForum
 * @copyright   (C) 2026 Joomla! Türkiye
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

namespace JoomlaTR\Component\JtForum\Site\Controller;

use Joomla\CMS\Language\Multilanguage;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\MVC\View\ViewInterface;
use JoomlaTR\Component\JtForum\Site\Service\DiscussionDraft;

\defined('_JEXEC') or die;

/**
 * Dispatch the public forum view.
 */
final class DisplayController extends BaseController
{
    protected $default_view = 'forum';

    protected function prepareViewModel(ViewInterface $view): void
    {
        parent::prepareViewModel($view);

        $model = $view->getModel();
        $model->setState('forum.category', $this->app->getInput()->getInt('catid', 0));
        $filter = $this->app->getInput()->getCmd('filter', '');
        $allowed = ['latest', 'popular', 'solved', 'unsolved', 'categories', 'all'];
        if (!$this->app->getIdentity()->guest) {
            array_push($allowed, 'following', 'followedtopics', 'followedcategories');
        }
        $model->setState('forum.filter', in_array($filter, $allowed, true) ? $filter : 'home');
        $model->setState('forum.compose', $this->app->getInput()->getBool('compose'));
        $model->setState('forum.tag', max(0, $this->app->getInput()->getInt('tagid', 0)));
        $model->setState('forum.edit', $this->app->getInput()->getInt('editpost', -1));
        $model->setState('forum.topic', $this->app->getInput()->getInt('topicid', $this->app->getInput()->getInt('id', 0)));
        $key = $this->app->getInput()->getCmd('draft', '');
        if ($key !== '' && !$this->app->getIdentity()->guest) {
            /** @var \Joomla\CMS\Application\SiteApplication $app */
            $app = $this->app;
            $topic = (int) $model->getState('forum.topic');
            $model->setState('forum.draft', DiscussionDraft::take(
                $app->getSession(), $key, (int) $app->getIdentity()->id,
                $topic, $topic ? 0 : (int) $model->getState('forum.category'), (int) $model->getState('forum.edit')
            ));
        }
        // Topic pages are clamped to the last visible reply by the view.
        $start = max(0, $this->app->getInput()->getInt('limitstart', $this->app->getInput()->getInt('start', 0)));
        $model->setState('forum.offset', $model->getState('forum.topic') ? $start : min(100000, $start));
        $model->setState(
            'forum.language',
            Multilanguage::isEnabled() ? $this->app->getLanguage()->getTag() : null
        );
    }
}
