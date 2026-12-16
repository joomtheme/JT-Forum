<?php

/**
 * @package     JTForum
 * @copyright   (C) 2026 Joomla! Türkiye
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\CMS\Router\Route;
use JoomlaTR\Component\JtForum\Administrator\Helper\MessageHtml;
use JoomlaTR\Component\JtForum\Administrator\Helper\AttachmentSize;
use JoomlaTR\Component\JtForum\Administrator\Helper\ReportOptions;

\defined('_JEXEC') or die;

$base = 'index.php?option=com_jtforum&view=moderation';
$id = (int) ($this->topic['id'] ?? 0);
$edit = function (int $post) use ($base, $id): void {
    if (isset($this->editable[$post])) {
        $url = $base . '&topicid=' . $id . '&start=' . $this->offset . '&editpost=' . $post;
        ?>
        <a class="btn btn-sm btn-outline-primary" href="<?php echo $this->escape(Route::_($url, false)); ?>">
            <?php echo Text::_('JACTION_EDIT'); ?>
        </a>
        <?php
    }
};
$button = function (string $action, int $post = 0) use ($base, $id): void {
    ?>
    <form method="post" action="<?php echo $this->escape(Route::_($base, false)); ?>" class="d-inline-block m-1">
        <input type="hidden" name="task" value="moderation.apply">
        <input type="hidden" name="start" value="<?php echo $this->offset; ?>">
        <input type="hidden" name="topicid" value="<?php echo $id; ?>">
        <input type="hidden" name="postid" value="<?php echo $post; ?>">
        <?php if (in_array($action, ['delete_topic', 'delete_reply', 'remove_attachment'], true)) : ?>
            <label><input type="checkbox" name="confirm" value="1" required>
                <?php echo $this->escape(Text::_('COM_JTFORUM_CONFIRM_DELETE')); ?>
            </label>
        <?php endif; ?>
        <button class="btn btn-outline-secondary btn-sm" name="action" value="<?php echo $this->escape($action); ?>">
            <?php echo $this->escape(Text::_('COM_JTFORUM_MOD_' . strtoupper($action))); ?>
        </button>
        <?php echo HTMLHelper::_('form.token'); ?>
    </form>
    <?php
};
?>
<div class="jtforum">
    <?php if ($this->topic === null) : ?>
        <form action="<?php echo $this->escape(Route::_($base, false)); ?>" method="post" name="adminForm" id="adminForm">
            <div id="j-main-container" class="j-main-container">
                <?php echo LayoutHelper::render('joomla.searchtools.default', ['view' => $this, 'options' => ['defaultLimit' => 30]]); ?>
                <div class="card">
                    <div class="card-body">
                        <div class="table-responsive position-relative">
                            <table class="table align-middle" id="jtforum-topic-list">
                                <caption class="visually-hidden"><?php echo $this->escape(Text::_('COM_JTFORUM_MENU_MODERATION')); ?></caption>
                                <thead>
                                    <tr>
                                        <td class="w-1 text-center"><?php echo HTMLHelper::_('grid.checkall'); ?></td>
                                        <th scope="col" class="w-1 text-center"><?php echo HTMLHelper::_('searchtools.sort', 'JSTATUS', 't.state', $this->direction, $this->column); ?></th>
                                        <th scope="col"><?php echo HTMLHelper::_('searchtools.sort', 'JGLOBAL_TITLE', 't.title', $this->direction, $this->column); ?></th>
                                        <th scope="col" class="d-none d-md-table-cell"><?php echo HTMLHelper::_('searchtools.sort', 'JCATEGORY', 'c.title', $this->direction, $this->column); ?></th>
                                        <th scope="col" class="d-none d-md-table-cell"><?php echo HTMLHelper::_('searchtools.sort', 'COM_JTFORUM_MOD_REPORTS', 'report_count', $this->direction, $this->column); ?></th>
                                        <th scope="col" class="d-none d-md-table-cell"><?php echo HTMLHelper::_('searchtools.sort', 'JAUTHOR', 'u.name', $this->direction, $this->column); ?></th>
                                        <th scope="col" class="d-none d-md-table-cell"><?php echo HTMLHelper::_('searchtools.sort', 'JDATE', 't.created', $this->direction, $this->column); ?></th>
                                        <th scope="col" class="d-none d-md-table-cell"><?php echo HTMLHelper::_('searchtools.sort', 'JGRID_HEADING_ID', 't.id', $this->direction, $this->column); ?></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($this->items as $i => $item) : ?>
                                        <tr class="row<?php echo $i % 2; ?>">
                                            <td class="text-center">
                                                <?php echo HTMLHelper::_('grid.id', $i, (int) $item['id'], false, 'cid', 'cb', $item['title']); ?>
                                            </td>
                                            <td class="text-center">
                                                <?php echo HTMLHelper::_('jgrid.published', (int) $item['state'], $i, 'moderation.'); ?>
                                            </td>
                                            <th scope="row">
                                                <a href="<?php echo $this->escape(Route::_($base . '&topicid=' . (int) $item['id'], false)); ?>"><?php echo $this->escape($item['title']); ?></a>
                                                <div class="small d-md-none">
                                                    <?php echo $this->escape($item['category_title']); ?>
                                                    · <?php echo Text::_('COM_JTFORUM_MOD_REPORTS'); ?> (<?php echo (int) $item['report_count']; ?>)
                                                </div>
                                            </th>
                                            <td class="d-none d-md-table-cell"><?php echo $this->escape($item['category_title']); ?></td>
                                            <td class="d-none d-md-table-cell"><?php echo (int) $item['report_count']; ?></td>
                                            <td class="d-none d-md-table-cell"><?php echo $this->escape($item['author'] ?? ''); ?></td>
                                            <td class="d-none d-md-table-cell"><?php echo HTMLHelper::_('date', $item['created'], Text::_('DATE_FORMAT_LC4')); ?></td>
                                            <td class="d-none d-md-table-cell"><?php echo (int) $item['id']; ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <?php if (!$this->items) : ?>
                    <div class="alert alert-info"><?php echo $this->escape(Text::_('JGLOBAL_NO_MATCHING_RESULTS')); ?></div>
                <?php endif; ?>
                <?php echo $this->pagination->getPaginationLinks(); ?>
                <input type="hidden" name="boxchecked" value="0">
                <input type="hidden" name="task" value="">
                <?php echo HTMLHelper::_('form.token'); ?>
            </div>
        </form>
    <?php else : ?>
        <?php echo HTMLHelper::_('uitab.startTabSet', 'forumTabs', ['active' => $this->offset ? 'replies' : 'topic', 'breakpoint' => 768]); ?>
        <?php echo HTMLHelper::_('uitab.addTab', 'forumTabs', 'topic', Text::_('COM_JTFORUM_MOD_OPENING')); ?>
        <h2 class="h4 mt-3"><?php echo $this->escape($this->topic['title']); ?></h2>
        <?php echo \Joomla\CMS\Layout\LayoutHelper::render('support', [
            'fields' => $this->supportFields,
            'topic' => $this->topic,
        ], JPATH_ADMINISTRATOR . '/components/com_jtforum/layouts'); ?>
        <div class="mb-3"><?php echo MessageHtml::render($this->topic['body'], (int) $this->topic['body_format']); ?></div>
        <?php if (!empty($this->attachments[0])) : ?>
            <h3 class="h6"><?php echo $this->escape(Text::_('COM_JTFORUM_ATTACHMENTS')); ?></h3>
            <ul class="list-group mb-3">
                <?php foreach ($this->attachments[0] as $file) : ?>
                    <li class="list-group-item">
                        <?php echo $this->escape($file['name']); ?> (<?php echo $this->escape(AttachmentSize::format((int) $file['size_bytes'])); ?>)
                        <?php $button('remove_attachment', (int) $file['id']); ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
        <div class="mb-3">
            <?php $edit(0); ?>
            <?php $canDelete = $this->getCurrentUser()->authorise('core.delete', 'com_jtforum.category.' . (int) $this->topic['catid']); ?>
            <?php if ($canDelete && !(int) $this->topic['state']) : ?>
                <?php $button('delete_topic'); ?>
            <?php endif; ?>
            <?php $button((int) $this->topic['state'] ? 'unpublish' : 'publish'); ?>
            <?php $button((int) $this->topic['pinned'] ? 'unpin' : 'pin'); ?>
            <?php $button((int) $this->topic['locked'] ? 'unlock' : 'lock'); ?>
            <?php if ((int) $this->topic['accepted_post_id']) : ?>
                <?php $button('unsolve'); ?>
            <?php endif; ?>
        </div>
        <?php echo HTMLHelper::_('uitab.endTab'); ?>
        <?php echo HTMLHelper::_('uitab.addTab', 'forumTabs', 'reports', Text::_('COM_JTFORUM_MOD_REPORTS')); ?>
        <?php if ($this->reports) : ?>
            <?php $reasons = ReportOptions::reasons(); ?>
            <h2 class="h5"><?php echo $this->escape(Text::_('COM_JTFORUM_MOD_REPORTS')); ?></h2>
            <p class="small"><?php echo $this->escape(Text::_('COM_JTFORUM_MOD_REPORT_LIMIT')); ?></p>
            <ul class="list-group mb-3">
                <?php foreach ($this->reports as $report) : ?>
                    <li class="list-group-item">
                        <?php echo (int) $report['post_id'] === 0 ? $this->escape(Text::_('COM_JTFORUM_MOD_OPENING')) : '#' . (int) $report['post_id']; ?>
                        · <?php echo $this->escape($reasons[$report['reason']] ?? $report['reason']); ?>
                        (<?php echo (int) $report['total']; ?>)
                        <?php $button('resolve_reports', (int) $report['post_id']); ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
        <?php if (!$this->reports) : ?>
            <p><?php echo Text::_('JGLOBAL_NO_MATCHING_RESULTS'); ?></p>
        <?php endif; ?>
        <?php echo HTMLHelper::_('uitab.endTab'); ?>
        <?php echo HTMLHelper::_('uitab.addTab', 'forumTabs', 'replies', Text::_('COM_JTFORUM_MOD_REPLIES')); ?>
        <?php foreach ($this->items as $i => $item) : ?>
            <article class="border rounded p-3 mb-3">
                <p class="small">#<?php echo (int) $item['id']; ?> · <?php echo $this->escape(Text::_((int) $item['state'] ? 'JPUBLISHED' : 'JUNPUBLISHED')); ?></p>
                <div class="mb-3"><?php echo MessageHtml::render($item['body'], (int) $item['body_format']); ?></div>
                <?php if (!empty($this->attachments[(int) $item['id']])) : ?>
                    <h3 class="h6"><?php echo $this->escape(Text::_('COM_JTFORUM_ATTACHMENTS')); ?></h3>
                    <ul class="list-group mb-3">
                        <?php foreach ($this->attachments[(int) $item['id']] as $file) : ?>
                            <li class="list-group-item">
                                <?php echo $this->escape($file['name']); ?> (<?php echo $this->escape(AttachmentSize::format((int) $file['size_bytes'])); ?>)
                                <?php $button('remove_attachment', (int) $file['id']); ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
                <?php $edit((int) $item['id']); ?>
                <?php if ($canDelete && !(int) $item['state']) : ?>
                    <?php $button('delete_reply', (int) $item['id']); ?>
                <?php endif; ?>
                <?php $button((int) $item['state'] ? 'hide_reply' : 'show_reply', (int) $item['id']); ?>
                <?php if ((int) $item['id'] === (int) $this->topic['accepted_post_id']) : ?>
                    <span class="badge bg-success"><?php echo $this->escape(Text::_('COM_JTFORUM_MOD_ACCEPTED')); ?></span>
                <?php elseif ((int) $item['user_id'] && (int) $item['state'] && (int) $this->topic['state']) : ?>
                    <?php $button('accept', (int) $item['id']); ?>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
        <?php if ($this->total > 30) : ?>
            <form action="<?php echo $this->escape(Route::_($base . '&topicid=' . $id, false)); ?>" method="post" id="adminForm" name="adminForm">
                <?php echo $this->pagination->getPaginationLinks(); ?>
                <input type="hidden" name="task" value="">
                <?php echo HTMLHelper::_('form.token'); ?>
            </form>
        <?php elseif (!$this->items) : ?>
            <p><?php echo Text::_('JGLOBAL_NO_MATCHING_RESULTS'); ?></p>
        <?php endif; ?>
        <?php echo HTMLHelper::_('uitab.endTab'); ?>
        <?php echo HTMLHelper::_('uitab.addTab', 'forumTabs', 'audit', Text::_('COM_JTFORUM_AUDIT')); ?>
        <div class="table-responsive position-relative">
            <table class="table">
                <caption><?php echo Text::_('COM_JTFORUM_AUDIT'); ?></caption>
                <thead><tr>
                    <th scope="col"><?php echo Text::_('JDATE'); ?></th>
                    <th scope="col"><?php echo Text::_('COM_JTFORUM_AUDIT_USER'); ?></th>
                    <th scope="col"><?php echo Text::_('COM_JTFORUM_AUDIT_ACTION'); ?></th>
                    <th scope="col"><?php echo Text::_('JGRID_HEADING_ID'); ?></th>
                </tr></thead>
                <tbody>
                <?php foreach ($this->audit as $entry) : ?>
                    <tr>
                        <td><?php echo HTMLHelper::_('date', $entry['created'], Text::_('DATE_FORMAT_LC2')); ?></td>
                        <td><?php echo (int) $entry['user_id']; ?></td>
                        <td><?php echo $this->escape(Text::_('COM_JTFORUM_MOD_' . strtoupper($entry['operation']))); ?></td>
                        <td><?php echo (int) $entry['target_id']; ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php echo HTMLHelper::_('uitab.endTab'); ?>
        <?php echo HTMLHelper::_('uitab.endTabSet'); ?>
    <?php endif; ?>
</div>
