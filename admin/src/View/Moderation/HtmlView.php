<?php

/**
 * @package     JTForum
 * @copyright   (C) 2026 Joomla! Türkiye
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

namespace JoomlaTR\Component\JtForum\Administrator\View\Moderation;

use Joomla\CMS\Language\Text;
use Joomla\CMS\Form\Form;
use Joomla\CMS\Pagination\Pagination;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;

\defined('_JEXEC') or die;

final class HtmlView extends BaseHtmlView
{
	/**
	 * Enabled fields for the current topic category.
	 *
	 * @var    array
	 * @since  1.1.0
	 */
	protected array $supportFields = [];

	/**
	 * Technical details recovered after a validation redirect.
	 *
	 * @var    array
	 * @since  1.1.0
	 */
	protected array $supportDraft = [];

	/**
	 * Original content revision for the moderator edit form.
	 *
	 * @var    string
	 * @since  1.1.0
	 */
	protected string $editRevision = '';

    protected ?Form $editForm = null;
    protected int $editing = -1;
    protected array $editable = [];
    protected string $column = '';
    protected string $direction = '';
    protected array $audit = [];
    protected ?array $topic = null;
    protected array $items = [];
    protected array $reports = [];
    protected array $attachments = [];
    protected int $offset = 0;
    public ?Form $filterForm = null;
    public array $activeFilters = [];
    public ?Pagination $pagination = null;
    public int $total = 0;

    public function display($tpl = null): void
    {
        $this->getDocument()->getWebAssetManager()->useStyle('com_jtforum.foundation');
        /** @var \JoomlaTR\Component\JtForum\Administrator\Model\ModerationModel $model */
        $model = $this->getModel();
        $id = (int) $model->getState('moderation.topic', 0);
        $this->offset = (int) $model->getState('moderation.offset', 0);

        if ($id !== 0) {
            $this->topic = $model->getTopic($id);
            $this->total = $model->getReplyCount($id);
            $this->pagination = new Pagination($this->total, $this->offset, 30);
            $this->offset = $this->pagination->limitstart;
            $this->items = $model->getReplies($id, $this->offset);
            $this->audit = $model->getAudit($id);
            $this->reports = $model->getReports($id);
            $this->attachments = $model->getAttachments($id, array_column($this->items, 'id'));
        } else {
            $list = $model->getState('moderation.list', []);
            [$this->column, $this->direction] = explode(' ', $model->validatedOrder($list['fullordering'] ?? ''));
            $this->filterForm = $model->getFilterForm();
            $this->activeFilters = array_filter($model->getState('moderation.filters', []), static fn ($value) => $value !== '');
            $this->total = $model->getTopicCount();
            $limit = (int) $model->getState('moderation.list', [])['limit'];
            $this->pagination = new Pagination($this->total, $this->offset, $limit);
            $this->items = $model->getTopics($this->pagination->limitstart, $limit);
        }

        if ($this->topic !== null) {
            $this->editing = (int) $model->getState('moderation.edit', -1);
            $editor = $model->getState('moderation.editor');
            $editor->setCurrentUser($this->getCurrentUser());
			$category = $editor->getCategories()[(int) $this->topic['catid']] ?? null;
			$this->supportFields = $category['support'] ?? [];

			if ((int) $this->topic['state'] === 1 && $category)
			{
                foreach (array_merge([$this->topic], $this->items) as $index => $record) {
                    $post = $index ? (int) $record['id'] : 0;
                    if ((int) $record['state'] === 1 && $editor->canEdit($this->topic, $record)) {
                        $this->editable[$post] = true;
                        if ($this->editing === $post) {
							$this->editRevision = $editor->editRevision($record);
                            $this->editForm = $editor->getForm($post ? 'reply' : 'topic');
                            $this->editForm->bind([
                                'title' => $this->topic['title'],
                                'alias' => $this->topic['alias'],
                                'body' => \JoomlaTR\Component\JtForum\Administrator\Helper\MessageHtml::render(
                                    $record['body'],
                                    (int) $record['body_format']
                                ),
                            ]);
                        }
                    }
                }
            }
            if ($this->editing >= 0 && !$this->editForm) {
                throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
            }
        }
        ToolbarHelper::title(Text::_('COM_JTFORUM_MENU_MODERATION'), 'comments');

        /** @var \Joomla\CMS\Document\HtmlDocument $document */
        $document = $this->getDocument();
        $toolbar = $document->getToolbar();
        if ($this->editForm) {

			if ($draft = $model->getState('moderation.draft'))
			{
				$this->editForm->bind($draft);
				$this->supportDraft = $draft['support'] ?? [];
			}

            // Keep root-relative links intact and omit TinyMCE's inaccessible resize separator.
            $document->addScriptOptions('plg_editor_tinymce', ['tinyMCE' => ['body' => ['resize' => false, 'convert_urls' => false]]]);
            $this->getDocument()->getWebAssetManager()->useScript('form.validate');
            $toolbar->apply('moderation.applyEdit');
            $toolbar->save('moderation.save');
            $toolbar->cancel('moderation.cancel');
            parent::display('edit');

            return;
        }
        if ($this->topic !== null) {
            $toolbar->linkButton('back', 'JTOOLBAR_BACK')
                ->url('index.php?option=com_jtforum&view=moderation')
                ->icon('icon-arrow-left');
        } elseif ($this->items) {
            $this->getDocument()->getWebAssetManager()->useScript('table.columns')->useScript('multiselect');
            $group = $toolbar->dropdownButton('status-group');
            $group->toggleSplit(false);
            $group->text('JTOOLBAR_CHANGE_STATUS')->icon('icon-ellipsis-h')
                ->buttonClass('btn btn-action')->listCheck(true);
            $actions = $group->getChildToolbar();
            $actions->publish('moderation.publish')->listCheck(true);
            $actions->unpublish('moderation.unpublish')->listCheck(true);
            foreach (['pin' => 'pin', 'unpin' => 'unpin', 'lock' => 'lock', 'unlock' => 'unlock'] as $task => $icon) {
                $actions->standardButton($task, 'COM_JTFORUM_MOD_' . strtoupper($task), 'moderation.' . $task)
                    ->icon('icon-' . $icon)->listCheck(true);
            }
        }
        if ($this->getCurrentUser()->authorise('core.admin', 'com_jtforum')
            || $this->getCurrentUser()->authorise('core.options', 'com_jtforum')) {
            $toolbar->preferences('com_jtforum');
        }

        parent::display($tpl);
    }
}
