<?php

/**
 * @package     JTForum
 * @copyright   (C) 2026 Joomla! Türkiye
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

namespace JoomlaTR\Component\JtForum\Site\View\Forum;

use Joomla\CMS\Access\Access;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Router\SiteRouter;
use Joomla\CMS\Factory;
use JoomlaTR\Component\JtForum\Site\Service\Router;
use Joomla\CMS\Uri\Uri;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use JoomlaTR\Component\JtForum\Administrator\Helper\AttachmentPolicy;

\defined('_JEXEC') or die;

/**
 * Render accessible category navigation and the discussion landing area.
 */
final class HtmlView extends BaseHtmlView
{
    protected string $guestLogin = '';
    protected string $guestRegister = '';
    protected array $categories = [];
    protected ?array $selectedCategory = null;
    protected array $stats = [];
    protected array $postingCategories = [];
    protected bool $compose = false;
    protected array $children = [];
    protected ?array $topic = null;
    protected array $records = [];
    protected array $authors = [];
    protected string $filter = 'latest';
    protected array $reactions = [];
    protected bool $canReact = false;

	/**
	 * Technical details recovered after a validation redirect.
	 *
	 * @var    array
	 * @since  1.1.0
	 */
	protected array $supportDraft = [];

    protected array $selectedTags = [];
    protected array $availableTags = [];
    protected array $topicTags = [];
    protected int $tagId = 0;
    protected bool $canTag = false;
    protected bool $canSubscribe = false;
    protected bool $subscribed = false;
    protected bool $mailEnabled = false;
    protected bool $mailPreference = false;
    protected bool $canReport = false;
    protected array $attachments = [];
    protected bool $canUpload = false;

	/**
	 * Extensions and MIME types permitted for new uploads.
	 *
	 * @var    array
	 * @since  1.3.0
	 */
	protected array $attachmentTypes = [];

    protected int $attachmentCount = 0;
    protected int $attachmentKib = 0;
    protected int $offset = 0;
    protected int $pageSize = 30;
    protected bool $hasMore = false;
    protected ?\Joomla\CMS\Form\Form $discussionForm = null;

    protected int $editing = -1;
    protected array $editable = [];

	/**
	 * Content fingerprint of the message being edited.
	 *
	 * @var    string
	 */
	protected string $editRevision = '';

    public function display($tpl = null): void
    {
        /** @var \JoomlaTR\Component\JtForum\Site\Model\ForumModel $model */
        $model = $this->getModel();
        $this->categories = $model->getCategories();
        $this->filter = $model->getState('forum.filter', 'latest');
        $topicId = (int) $model->getState('forum.topic', 0);
        $this->offset = (int) $model->getState('forum.offset', 0);

        if ($topicId !== 0) {
            $this->topic = $model->getDiscussion($topicId, $this->categories);
            $this->selectedCategory = $this->categories[(int) $this->topic['catid']];
            $this->pageSize = $model::REPLIES_PER_PAGE;
            $this->offset = min(
                intdiv($this->offset, $this->pageSize),
                intdiv(max(0, $this->topic['total'] - 2), $this->pageSize)
            ) * $this->pageSize;
            $this->records = $model->getReplies($topicId, $this->categories, $this->offset);
            $this->trimPage();
            $this->authors = $model->getAuthors(array_merge([$this->topic], $this->records));
            $this->reactions = $model->getReactions($topicId, array_column($this->records, 'id'));
            $this->canReact = $model->canPost((int) $this->topic['catid'], 'forum.react');

            if (!(int) $this->topic['locked'] && $model->canPost((int) $this->topic['catid'], 'forum.reply.create')) {
                $this->discussionForm = $model->getForm('reply');
            }
        } else {
            $this->selectedCategory = $model->getSelectedCategory($this->categories);
            $this->records = $this->filter === 'categories' ? [] : $model->getTopics($this->categories, $this->selectedCategory, $this->offset);
            $this->trimPage();
            $this->authors = $model->getAuthors($this->records);

            if ($this->selectedCategory !== null && $model->canPost($this->selectedCategory['id'], 'forum.topic.create')) {
                $this->discussionForm = $model->getForm('topic');
                $this->compose = (bool) $model->getState('forum.compose');
            }
        }

        if ($this->selectedCategory !== null) {
            $this->canSubscribe = $model->canPost($this->selectedCategory['id'], 'forum.subscribe');
            $this->subscribed = $model->isSubscribed($this->topic === null ? 'category' : 'topic', $this->topic === null ? $this->selectedCategory['id'] : (int) $this->topic['id']);
            $this->mailEnabled = (bool) ComponentHelper::getParams('com_jtforum')->get('mail_notifications', 0);
            $this->mailPreference = $this->subscribed && $model->getMailPreference($this->topic === null ? 'category' : 'topic', $this->topic === null ? $this->selectedCategory['id'] : (int) $this->topic['id']);
            $this->canReport = $this->topic !== null && $model->canPost($this->selectedCategory['id'], 'forum.report');
        }

        $this->availableTags = $model->getAvailableTags();
        $this->tagId = (int) $model->getState('forum.tag', 0);
        $this->topicTags = $model->getTopicTags($this->topic === null ? array_column($this->records, 'id') : [(int) $this->topic['id']], $this->availableTags);
        $this->canTag = $this->topic === null && $this->selectedCategory !== null
            && $model->canPost($this->selectedCategory['id'], 'forum.tag');

        if ($this->topic !== null) {
            $this->editing = (int) $model->getState('forum.edit', -1);
            foreach (array_merge([$this->topic], $this->records) as $index => $message) {
                $post = $index ? (int) $message['id'] : 0;
                if ($model->canEdit($this->topic, $message)) {
                    $this->editable[$post] = true;
                    if ($this->editing === $post) {
                        $this->discussionForm = $model->getForm($post ? 'reply' : 'topic');
						$this->editRevision = $model->editRevision($message);
                        $this->discussionForm->bind([
                            'title' => $this->topic['title'],
                            'alias' => $this->topic['alias'],
                            'body' => \JoomlaTR\Component\JtForum\Administrator\Helper\MessageHtml::render(
                                $message['body'],
                                (int) $message['body_format']
                            ),
                        ]);
                    }
                }
            }
            if ($this->editing >= 0 && !isset($this->editable[$this->editing])) {
                throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
            }
            $this->attachments = $model->getAttachments((int) $this->topic['id'], array_column($this->records, 'id'));
        }
        if ($this->discussionForm !== null && ($draft = $model->getState('forum.draft'))) {
            $this->discussionForm->bind($draft);
            $this->selectedTags = $draft['tags'];
			$this->supportDraft = $draft['support'] ?? [];
            $this->compose = true;
        }
        $this->canUpload = $this->editing < 0 && $this->discussionForm !== null && $this->selectedCategory !== null
            && AttachmentPolicy::enabled() && $model->canPost($this->selectedCategory['id'], 'forum.attachment.upload');

		if ($this->canUpload)
		{
			$this->attachmentTypes = AttachmentPolicy::allowedTypes();
			$this->canUpload = (bool) $this->attachmentTypes;
		}

        $this->attachmentCount = AttachmentPolicy::maxCount();
        $this->attachmentKib = intdiv(AttachmentPolicy::maxBytes(), 1024);
        $directory = $this->topic === null && $this->filter === 'categories';
        $parent = $directory ? 1 : ($this->selectedCategory['id'] ?? 1);
        $this->children = array_filter(
            $this->categories,
            static fn (array $category): bool => $category['parent_id'] === $parent
        );

        if ($this->topic === null) {
            if (!$directory && ($this->filter !== 'home' || $this->tagId || $this->offset)) {
                $this->children = [];
            }
            if (!$this->selectedCategory && !$this->tagId && !$this->offset && $this->filter === 'home') {
                $featured = (array) ComponentHelper::getParams('com_jtforum')->get('featured', []);
                if ($featured) {
                    $this->children = array_intersect_key($this->children, array_flip(array_map('intval', $featured)));
                }
            }
            if (!$this->selectedCategory && $this->filter === 'home'
                && !ComponentHelper::getParams('com_jtforum')->get('show_categories', 1)) {
                $this->children = [];
            }
            $this->stats = $model->getCategoryStats($this->children, $directory);
        }

        if (!$this->getCurrentUser()->guest) {
            $this->postingCategories = array_filter(
                $this->categories,
                static fn (array $item): bool => $model->canPost($item['id'], 'forum.topic.create')
            );
        }

        if ($this->getCurrentUser()->guest) {
            $this->prepareInvitation();
        }

        $document = $this->getDocument();

		if ($document instanceof \Joomla\CMS\Document\HtmlDocument && Factory::getApplication()->get('sef'))
		{
			$router = Factory::getContainer()->get(SiteRouter::class)->getComponentRouter('com_jtforum');

			if ($router instanceof Router)
			{
				$router->prime($topicId ? [$topicId] : array_merge(array_column($this->records, 'id'), array_column($this->stats, 'id')));
			}

			if (!empty($this->selectedCategory['public']) && !$this->compose && $this->editing < 0)
			{
				$url = 'index.php?option=com_jtforum&view=forum';
				$url .= $topicId ? '&topicid=' . $topicId : '&catid=' . $this->selectedCategory['id'];

				if (!$topicId && $this->filter !== 'home')
				{
					$url .= '&filter=' . $this->filter;
				}

				if (!$topicId && $this->tagId)
				{
					$url .= '&tagid=' . $this->tagId;
				}

				if ($this->offset)
				{
					$url .= '&start=' . $this->offset;
				}

				$document->addHeadLink(Route::_($url, true, 0, true), 'canonical');
			}
		}

        $document->getWebAssetManager()->useStyle('com_jtforum.frontend')->useScript('com_jtforum.navigation');
        if ($this->discussionForm !== null) {
            // Keep root-relative links intact and omit TinyMCE's inaccessible resize separator.
            $document->addScriptOptions('plg_editor_tinymce', ['tinyMCE' => ['body' => ['resize' => false, 'convert_urls' => false]]]);
        }

		if ($this->discussionForm !== null && $this->topic !== null && $this->editing < 0)
		{
			$document->getWebAssetManager()->useScript('com_jtforum.quotes');
		}

        if ($this->discussionForm !== null && $this->canTag && $this->availableTags) {
            Text::script('JGLOBAL_SELECT_NO_RESULTS_MATCH');
            Text::script('JGLOBAL_SELECT_PRESS_TO_SELECT');
            $document->getWebAssetManager()
                ->usePreset('choicesjs')
                ->useScript('webcomponent.field-fancy-select');
        }
        if ($this->attachments) {
            $document->getWebAssetManager()->useStyle('com_jtforum.gallery')->useScript('com_jtforum.gallery');
        }
        if ($this->canUpload) {
            $document->getWebAssetManager()->useScript('com_jtforum.attachments');
        }
        $title = $this->topic['title'] ?? $this->selectedCategory['title'] ?? Text::_('COM_JTFORUM');
        if ($this->offset > 0) {
            $title .= ' – ' . Text::sprintf('COM_JTFORUM_PAGE_NUMBER', 1 + intdiv($this->offset, $this->pageSize));
        }
        $document->setTitle($title);
        if ($this->editing >= 0 || $this->compose) {
            $document->setMetadata('robots', 'noindex, nofollow');
        }

        parent::display($tpl);
    }

    /** Predict participation for the default member group. Writes still use the actual identity. */
    private function prepareInvitation(): void
    {
        $reply = $this->topic !== null;
        $params = ComponentHelper::getParams('com_jtforum');
        if (!$params->get($reply ? 'guest_discussion' : 'guest_login', 1) || !empty($this->topic['locked'])) {
            return;
        }

        $users = ComponentHelper::getParams('com_users');
        $group = (int) $users->get('new_usertype', 2);
        $action = $reply ? 'forum.reply.create' : 'forum.topic.create';
        $categories = $this->selectedCategory ? [$this->selectedCategory] : $this->categories;

        foreach ($categories as $category) {
            if (!Access::checkGroup($group, $action, 'com_jtforum.category.' . $category['id'])) {
                continue;
            }

            $return = Uri::getInstance()->toString(['scheme', 'host', 'port', 'path', 'query']);
            $this->guestLogin = Route::_('index.php?option=com_users&view=login&return=' . rawurlencode(base64_encode($return)), false);
            if ($reply && $params->get('guest_register', 1) && $users->get('allowUserRegistration', 0)) {
                $this->guestRegister = Route::_('index.php?option=com_users&view=registration', false);
            }

            break;
        }
    }

    /** Exclude the pagination lookahead row before loading related records. */
    private function trimPage(): void
    {
        $this->hasMore = count($this->records) > $this->pageSize;
        $this->records = array_slice($this->records, 0, $this->pageSize);
    }
}
