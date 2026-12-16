<?php

/**
 * @package     JTForum
 * @copyright   (C) 2026 Joomla! Türkiye
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use JoomlaTR\Component\JtForum\Administrator\Helper\AttachmentPolicy;
use JoomlaTR\Component\JtForum\Administrator\Helper\AttachmentPreview;
use JoomlaTR\Component\JtForum\Administrator\Helper\MessageHtml;
use JoomlaTR\Component\JtForum\Administrator\Helper\AttachmentSize;
use JoomlaTR\Component\JtForum\Administrator\Helper\ReportOptions;

\defined('_JEXEC') or die;

$reportReasons = [];
$reportButton = $reportLabel = $reportPlaceholder = $reportSubmit = '';
if ($this->canReport) {
    $reportReasons = ReportOptions::reasons();
    $reportButton = ReportOptions::text('button');
    $reportLabel = ReportOptions::text('reason');
    $reportPlaceholder = ReportOptions::text('placeholder');
    $reportSubmit = ReportOptions::text('submit');
}

$base = 'index.php?option=com_jtforum&view=forum';
$categoryId = $this->selectedCategory['id'] ?? 0;
$topicId = (int) ($this->topic['id'] ?? 0);
$pageUrl = $base . ($topicId ? '&topicid=' . $topicId : '&catid=' . $categoryId . '&filter=' . $this->filter . '&tagid=' . $this->tagId);
?>
<section class="jtforum-discussions" aria-labelledby="<?php echo $topicId ? 'jtforum-section-title' : 'jtforum-discussions-title'; ?>">
    <?php if ($topicId) : ?>
        <div class="jtforum-crumbs d-flex flex-wrap align-items-center gap-2 mb-3">
            <a href="<?php echo $this->escape(Route::_($base . '&catid=' . $categoryId, false)); ?>">
                <?php echo $this->escape($this->selectedCategory['path']); ?>
            </a>
            <?php foreach ($this->topicTags[$topicId] ?? [] as $tag) : ?>
                <a class="badge bg-secondary text-white text-decoration-none" href="<?php echo $this->escape(Route::_($base . '&tagid=' . $tag['id'], false)); ?>"><?php echo $this->escape($tag['title']); ?></a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
    <?php if ($this->canSubscribe || $this->subscribed) : ?>
        <div class="jtforum-follow-panel mb-3">
            <div class="d-flex flex-wrap align-items-center gap-2">
                <form method="post" action="<?php echo $this->escape(Route::_($base, false)); ?>">
                    <input type="hidden" name="task" value="discussion.subscribe">
                    <input type="hidden" name="target_type" value="<?php echo $topicId ? 'topic' : 'category'; ?>">
                    <input type="hidden" name="target_id" value="<?php echo $topicId ?: $categoryId; ?>">
                    <?php echo HTMLHelper::_('form.token'); ?>
                    <button type="submit" class="btn btn-sm <?php echo $this->subscribed ? 'btn-outline-primary' : 'btn-outline-secondary'; ?>" name="subscription" value="<?php echo $this->subscribed ? 'unfollow' : 'follow'; ?>">
                        <span class="icon-bookmark me-2" aria-hidden="true"></span><?php echo $this->escape(Text::_('COM_JTFORUM_' . ($this->subscribed ? 'UNFOLLOW_' : 'FOLLOW_') . ($topicId ? 'TOPIC' : 'CATEGORY'))); ?>
                    </button>
                </form>
                <?php if ($this->subscribed && ($this->mailPreference || ($this->mailEnabled && $this->canSubscribe))) : ?>
                    <form method="post" action="<?php echo $this->escape(Route::_($base, false)); ?>">
                        <input type="hidden" name="task" value="discussion.mailPreference">
                        <input type="hidden" name="target_type" value="<?php echo $topicId ? 'topic' : 'category'; ?>">
                        <input type="hidden" name="target_id" value="<?php echo $topicId ?: $categoryId; ?>">
                        <?php echo HTMLHelper::_('form.token'); ?>
                        <button type="submit" class="btn btn-sm <?php echo $this->mailPreference && $this->mailEnabled ? 'btn-outline-primary' : 'btn-outline-secondary'; ?>" name="mail_action" value="<?php echo $this->mailPreference ? 'disable' : 'enable'; ?>">
                            <span class="icon-envelope me-2" aria-hidden="true"></span><?php echo $this->escape(Text::_($this->mailPreference ? 'COM_JTFORUM_MAIL_MUTE' : 'COM_JTFORUM_MAIL_OPT_IN')); ?>
                        </button>
                    </form>
                <?php endif; ?>
            </div>
            <p class="small text-body-secondary mb-0 mt-2">
                <?php echo $this->escape(Text::_($this->subscribed ? 'COM_JTFORUM_FOLLOW_ACTIVE' : ($topicId ? 'COM_JTFORUM_FOLLOW_TOPIC_HELP' : 'COM_JTFORUM_FOLLOW_CATEGORY_HELP'))); ?>
                <?php if ($this->subscribed) : ?>
                    <?php echo $this->escape(Text::_(!$this->mailEnabled ? 'COM_JTFORUM_MAIL_SITE_OFF' : ($this->mailPreference ? 'COM_JTFORUM_MAIL_ACTIVE' : 'COM_JTFORUM_MAIL_INACTIVE'))); ?>
                <?php endif; ?>
            </p>
        </div>
    <?php endif; ?>
    <?php if ($this->topic !== null) : ?>
        <?php if ($this->editing < 0 && !$this->offset) : ?>
            <form hidden class="jtforum-impression" method="post" action="<?php echo $this->escape(Route::_($base, false)); ?>">
                <input type="hidden" name="task" value="discussion.impression">
                <input type="hidden" name="topicid" value="<?php echo $topicId; ?>">
                <?php echo HTMLHelper::_('form.token'); ?>
            </form>
        <?php endif; ?>
        <?php if ((int) $this->topic['locked']) : ?>
            <p class="small"><span class="icon-lock" aria-hidden="true"></span> <?php echo $this->escape(Text::_('COM_JTFORUM_LOCKED')); ?></p>
        <?php endif; ?>
        <?php foreach (array_merge([$this->topic], $this->records) as $index => $record) : ?>
            <?php
            $accepted = $index > 0 && (int) $record['id'] === (int) $this->topic['accepted_post_id'];
            $author = $this->authors[(int) $record['user_id']] ?? Text::_('COM_JTFORUM_UNKNOWN_USER');
            $postId = $index === 0 ? 0 : (int) $record['id'];
            $reaction = $this->reactions[$postId] ?? ['total' => 0, 'liked' => 0];
            ?>
            <?php if ($index === 1) : ?><div id="jtforum-replies" tabindex="-1"></div><?php endif; ?>
            <article id="jtforum-post-<?php echo $postId; ?>" tabindex="-1"
                data-position="<?php echo $index ? $this->offset + $index + 1 : 1; ?>"
                class="jtforum-post<?php echo $accepted ? ' jtforum-accepted' : ''; ?>">
                <?php if ($index > 0 && (int) $record['id'] === (int) $this->topic['accepted_post_id']) : ?>
                    <p class="fw-semibold jtforum-solution"><span class="icon-check-circle" aria-hidden="true"></span> <?php echo $this->escape(Text::_('COM_JTFORUM_SOLVED')); ?></p>
                <?php endif; ?>
                <div class="jtforum-author mb-3">
                    <a class="jtforum-permalink" href="<?php echo $this->escape(Route::_($pageUrl . '&start=' . ($index ? $this->offset : 0), false)); ?>#jtforum-post-<?php echo $postId; ?>">
                        <span class="visually-hidden"><?php echo $this->escape(Text::_('COM_JTFORUM_PERMALINK')); ?></span>
                        #<?php echo $index ? $this->offset + $index + 1 : 1; ?>
                    </a>
                    <span class="jtforum-avatar" aria-hidden="true"><?php echo $this->escape(mb_strtoupper(mb_substr($author, 0, 1))); ?></span>
                    <div>
                        <strong><?php echo $this->escape($author); ?></strong>
                        <div class="small text-body-secondary"><?php echo $this->escape(HTMLHelper::_('date', $record['created'], Text::_('DATE_FORMAT_LC2'))); ?></div>
                    </div>
                </div>
                <div class="jtforum-message<?php echo (int) $record['body_format'] === 1 ? ' jtforum-rich-message' : ''; ?>"><?php echo MessageHtml::render($record['body'], (int) $record['body_format']); ?></div>
                <?php if (!empty($this->attachments[$postId])) : ?>
                    <div class="jtforum-attachments mt-3">
                        <h3 class="jtforum-files-title">
                            <span class="icon-paperclip" aria-hidden="true"></span>
                            <?php echo $this->escape(Text::_('COM_JTFORUM_ATTACHMENTS')); ?>
                        </h3>
                        <ul class="jtforum-files list-unstyled mb-0">
                            <?php foreach ($this->attachments[$postId] as $file) : ?>
                                <?php $isImage = in_array($file['mime'], AttachmentPolicy::IMAGES, true); ?>
                                <li class="jtforum-attachment<?php echo $isImage ? ' jtforum-picture' : ''; ?>">
                                    <?php if ($isImage) : ?>
                                        <?php $preview = AttachmentPreview::supports($file['mime']); ?>
                                        <button type="button" class="jtforum-enlarge" disabled<?php echo $preview ? '' : ' hidden'; ?>
                                            aria-haspopup="dialog" aria-label="<?php echo $this->escape(Text::sprintf('COM_JTFORUM_ENLARGE', $file['name'])); ?>">
                                            <?php if ($preview) : ?>
                                                <img width="480" height="320" loading="lazy" decoding="async"
                                                    src="<?php echo $this->escape(Route::_($base . '&format=raw&task=attachment.preview&id=' . (int) $file['id'], false)); ?>"
                                                    alt="<?php echo $this->escape(Text::sprintf('COM_JTFORUM_ATTACHMENT_PREVIEW_ALT', $file['name'])); ?>">
                                            <?php endif; ?>
                                            <span class="icon-search-plus" aria-hidden="true"></span>
                                        </button>
                                        <span class="jtforum-preview-error small"<?php echo $preview ? ' hidden' : ''; ?>>
                                            <?php echo $this->escape(Text::_('COM_JTFORUM_PREVIEW_UNAVAILABLE')); ?>
                                        </span>
                                    <?php endif; ?>
                                    <a class="jtforum-file-download" download
                                        data-mime="<?php echo $this->escape($file['mime']); ?>" data-size="<?php echo (int) $file['size_bytes']; ?>"
                                        href="<?php echo $this->escape(Route::_($base . '&format=raw&task=attachment.download&id=' . (int) $file['id'], false)); ?>">
                                        <span class="visually-hidden"><?php echo $this->escape(Text::_('COM_JTFORUM_DOWNLOAD')); ?></span>
                                        <bdi class="jtforum-file-name"><?php echo $this->escape($file['name']); ?></bdi>
                                        <span class="jtforum-file-size"><?php echo $this->escape(AttachmentSize::format((int) $file['size_bytes'])); ?></span>
                                        <span class="icon-download" aria-hidden="true"></span>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>
                <div class="jtforum-actions">
                    <?php if ($this->discussionForm && $this->editing < 0) : ?>
                        <a class="btn btn-sm btn-outline-secondary" href="#jtforum-editor"><?php echo $this->escape(Text::_('COM_JTFORUM_REPLY')); ?></a>
                        <button type="button" class="btn btn-sm btn-outline-secondary jtforum-quote" hidden
                            aria-controls="jtforum-editor"
                            aria-label="<?php echo $this->escape(Text::sprintf('COM_JTFORUM_QUOTE_POST', $index ? $this->offset + $index + 1 : 1, $author)); ?>">
                            <span class="fa-solid fa-quote-left me-1" aria-hidden="true"></span>
                            <?php echo $this->escape(Text::_('COM_JTFORUM_QUOTE')); ?>
                        </button>
                    <?php endif; ?>
                    <?php if (isset($this->editable[$postId])) : ?>
                        <a class="btn btn-sm btn-outline-secondary" href="<?php echo $this->escape(Route::_($pageUrl . '&start=' . $this->offset . '&editpost=' . $postId, false)); ?>#jtforum-editor">
                            <?php echo Text::_('JACTION_EDIT'); ?>
                        </a>
                    <?php endif; ?>
                    <div>
                        <?php if ($this->canReact) : ?>
                            <form method="post" action="<?php echo $this->escape(Route::_($base, false)); ?>">
                                <input type="hidden" name="task" value="discussion.react">
                                <input type="hidden" name="topicid" value="<?php echo $topicId; ?>">
                                <input type="hidden" name="postid" value="<?php echo $postId; ?>">
                                <input type="hidden" name="start" value="<?php echo $this->offset; ?>">
                                <?php echo HTMLHelper::_('form.token'); ?>
                                <button type="submit" class="btn btn-sm btn-outline-secondary" name="reaction"
                                    value="<?php echo (int) $reaction['liked'] ? 'unlike' : 'like'; ?>"
                                    aria-pressed="<?php echo (int) $reaction['liked'] ? 'true' : 'false'; ?>">
                                    <span class="icon-heart me-2" aria-hidden="true"></span>
                                    <?php echo $this->escape(Text::_((int) $reaction['liked'] ? 'COM_JTFORUM_UNLIKE' : 'COM_JTFORUM_LIKE')); ?>
                                    (<?php echo (int) $reaction['total']; ?>)
                                </button>
                            </form>
                        <?php else : ?>
                            <span class="small"><span class="icon-heart me-2" aria-hidden="true"></span> <?php echo $this->escape(Text::_('COM_JTFORUM_LIKES')); ?>: <?php echo (int) $reaction['total']; ?></span>
                        <?php endif; ?>
                    </div>
                    <?php if ($this->canReport) : ?>
                        <details class="jtforum-report">
                            <summary class="btn btn-sm btn-outline-secondary">
                                <span class="icon-flag me-1" aria-hidden="true"></span>
                                <?php echo $this->escape($reportButton); ?>
                            </summary>
                            <form method="post" class="jtforum-report-form" action="<?php echo $this->escape(Route::_($base, false)); ?>">
                                <input type="hidden" name="task" value="discussion.report">
                                <input type="hidden" name="start" value="<?php echo $this->offset; ?>">
                                <input type="hidden" name="topicid" value="<?php echo $topicId; ?>">
                                <input type="hidden" name="postid" value="<?php echo $postId; ?>">
                                <label for="jtforum-report-<?php echo $postId; ?>"><?php echo $this->escape($reportLabel); ?></label>
                                <select class="form-select mb-2" id="jtforum-report-<?php echo $postId; ?>" name="reason" required>
                                    <option value=""><?php echo $this->escape($reportPlaceholder); ?></option>
                                    <?php foreach ($reportReasons as $reason => $reasonLabel) : ?>
                                        <option value="<?php echo $this->escape($reason); ?>"><?php echo $this->escape($reasonLabel); ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <?php echo HTMLHelper::_('form.token'); ?>
                                <button type="submit" class="btn btn-sm btn-primary"><?php echo $this->escape($reportSubmit); ?></button>
                            </form>
                        </details>
                    <?php endif; ?>
                </div>
            </article>
        <?php endforeach; ?>
    <?php else : ?>
        <h2 class="h5" id="jtforum-discussions-title"><?php echo $this->escape(Text::_('COM_JTFORUM_DISCUSSIONS')); ?></h2>
        <nav class="jtforum-filters mb-3" aria-label="<?php echo $this->escape(Text::_('COM_JTFORUM_FILTERS')); ?>">
            <?php $filters = ['latest', 'popular', 'solved', 'unsolved']; ?>
            <?php if (!$this->getCurrentUser()->guest) : ?>
                <?php $filters[] = 'following'; ?>
            <?php endif; ?>
            <?php foreach ($filters as $filter) : ?>
                <a class="btn btn-sm <?php echo ($this->filter === 'home' ? 'latest' : $this->filter) === $filter ? 'btn-primary' : 'btn-outline-secondary'; ?>"
                    href="<?php echo $this->escape(Route::_($base . '&catid=' . $categoryId . '&filter=' . $filter . '&tagid=' . $this->tagId, false)); ?>"
                    <?php if (($this->filter === 'home' ? 'latest' : $this->filter) === $filter) : ?>aria-current="page"<?php endif; ?>>
                    <?php echo $this->escape(Text::_('COM_JTFORUM_' . strtoupper($filter))); ?>
                </a>
            <?php endforeach; ?>
        </nav>
        <?php if ($this->tagId > 0 && isset($this->availableTags[$this->tagId])) : ?>
            <p><?php echo $this->escape(Text::_('COM_JTFORUM_TAGS')); ?>: <?php echo $this->escape($this->availableTags[$this->tagId]['title']); ?>
                <a class="ms-2" href="<?php echo $this->escape(Route::_($base . '&catid=' . $categoryId . '&filter=' . $this->filter, false)); ?>"><?php echo $this->escape(Text::_('COM_JTFORUM_TAG_CLEAR')); ?></a>
            </p>
        <?php endif; ?>
        <?php if ($this->records) : ?>
            <ul class="jtforum-topic-list list-unstyled">
                <?php foreach ($this->records as $record) : ?>
                    <?php
                    $author = $this->authors[(int) $record['user_id']] ?? Text::_('COM_JTFORUM_UNKNOWN_USER');
                    $category = $this->categories[(int) $record['catid']];
                    $absolute = $this->escape(HTMLHelper::_('date', $record['last_activity'], Text::_('DATE_FORMAT_LC2')));
                    ?>
                    <li class="jtforum-topic-row">
                        <div class="jtforum-people">
                            <span class="jtforum-avatar" aria-hidden="true"><?php echo $this->escape(mb_strtoupper(mb_substr($author, 0, 1))); ?></span>
                            <?php if (!empty($record['participant_id']) && isset($this->authors[(int) $record['participant_id']])) : ?>
                                <?php $participant = $this->authors[(int) $record['participant_id']]; ?>
                                <span class="jtforum-avatar" title="<?php echo $this->escape($participant); ?>">
                                    <span aria-hidden="true"><?php echo $this->escape(mb_strtoupper(mb_substr($participant, 0, 1))); ?></span>
                                    <span class="visually-hidden"><?php echo $this->escape($participant); ?></span>
                                </span>
                            <?php endif; ?>
                        </div>
                        <div class="jtforum-subject">
                            <?php if ((int) $record['pinned']) : ?>
                                <span class="small"><span class="icon-thumbtack" aria-hidden="true"></span> <?php echo $this->escape(Text::_('COM_JTFORUM_PINNED')); ?></span>
                            <?php endif; ?>
                            <?php if ((int) $record['locked']) : ?>
                                <span class="small"><span class="icon-lock" aria-hidden="true"></span> <?php echo $this->escape(Text::_('COM_JTFORUM_LOCKED')); ?></span>
                            <?php endif; ?>
                            <?php if ((int) $record['accepted_post_id']) : ?>
                                <span class="small"><span class="icon-check-circle" aria-hidden="true"></span> <?php echo $this->escape(Text::_('COM_JTFORUM_SOLVED')); ?></span>
                            <?php endif; ?>
                            <a class="fw-semibold" href="<?php echo $this->escape(Route::_($base . '&topicid=' . (int) $record['id'], false)); ?>">
                                <?php echo $this->escape($record['title']); ?>
                            </a>
                            <div class="jtforum-meta small align-items-center">
                                <a href="<?php echo $this->escape(Route::_($base . '&catid=' . $category['id'], false)); ?>">
                                    <span class="jtforum-<?php echo $category['tone']; ?> icon-<?php echo $category['icon']; ?>" aria-hidden="true"></span>
                                    <?php echo $this->escape($category['title']); ?>
                                </a>
                                <span><?php echo $this->escape($author); ?></span>
                                <?php foreach ($this->topicTags[(int) $record['id']] ?? [] as $tag) : ?>
                                    <a class="badge bg-secondary text-white" href="<?php echo $this->escape(Route::_($base . '&tagid=' . $tag['id'], false)); ?>"><?php echo $this->escape($tag['title']); ?></a>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <span class="jtforum-count small">
                            <span class="icon-comments" aria-hidden="true"></span>
                            <span class="visually-hidden"><?php echo $this->escape(Text::_('COM_JTFORUM_REPLIES')); ?></span>
                            <?php echo (int) $record['reply_count']; ?>
                            <span class="icon-eye ms-2" aria-hidden="true"></span>
                            <span class="visually-hidden"><?php echo $this->escape(Text::_('COM_JTFORUM_VIEWS')); ?></span>
                            <span class="jtforum-views"><?php echo (int) $record['view_count']; ?></span>
                        </span>
                        <time class="small" datetime="<?php echo $this->escape(Joomla\CMS\Factory::getDate($record['last_activity'])->toISO8601()); ?>" title="<?php echo $absolute; ?>">
                            <span class="visually-hidden"><?php echo $this->escape(Text::_('COM_JTFORUM_ACTIVITY')); ?> <?php echo $absolute; ?></span>
                            <?php echo $this->escape(Joomla\CMS\HTML\Helpers\Date::relative($record['last_activity'])); ?>
                        </time>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php else : ?>
            <div class="jtforum-empty-state">
                <span class="icon-comments" aria-hidden="true"></span>
                <p class="mb-0"><?php echo $this->escape(Text::_('COM_JTFORUM_NO_TOPICS')); ?></p>
            </div>
        <?php endif; ?>
    <?php endif; ?>

    <?php if ($this->offset > 0 || $this->hasMore) : ?>
        <nav class="d-flex gap-3 my-3" aria-label="<?php echo $this->escape(Text::_('COM_JTFORUM_PAGINATION')); ?>">
            <?php if ($this->offset > 0) : ?>
                <a href="<?php echo $this->escape(Route::_($pageUrl . '&start=' . max(0, $this->offset - $this->pageSize), false)); ?>">
                    <?php echo $this->escape(Text::_('JPREV')); ?>
                </a>
            <?php endif; ?>
            <?php if ($this->hasMore) : ?>
                <a href="<?php echo $this->escape(Route::_($pageUrl . '&start=' . ($this->offset + $this->pageSize), false)); ?>">
                    <?php echo $this->escape(Text::_('JNEXT')); ?>
                </a>
            <?php endif; ?>
        </nav>
    <?php endif; ?>

    <?php if ($topicId && $this->guestLogin) : ?>
        <section class="jtforum-invite jtforum-join" aria-labelledby="jtforum-join-title">
            <div>
                <h2 class="h5 mb-1" id="jtforum-join-title"><?php echo Text::_('COM_JTFORUM_JOIN_DISCUSSION'); ?></h2>
                <p class="mb-0"><?php echo Text::_($this->guestRegister ? 'COM_JTFORUM_LOGIN_OR_REGISTER_TO_REPLY' : 'COM_JTFORUM_LOGIN_TO_REPLY'); ?></p>
            </div>
            <div class="d-flex gap-2 flex-wrap">
                <a class="btn btn-primary" href="<?php echo $this->escape($this->guestLogin); ?>"><?php echo Text::_('COM_JTFORUM_LOGIN'); ?></a>
                <?php if ($this->guestRegister) : ?>
                    <a class="btn btn-outline-primary" href="<?php echo $this->escape($this->guestRegister); ?>"><?php echo Text::_('COM_JTFORUM_REGISTER'); ?></a>
                <?php endif; ?>
            </div>
        </section>
    <?php endif; ?>
    <?php if ($this->discussionForm !== null) : ?>
        <details class="mt-4" id="jtforum-editor"<?php echo $this->editing >= 0 || $this->compose ? ' open' : ''; ?>>
            <summary class="btn btn-primary"><?php echo $this->escape(Text::_($this->editing >= 0 ? 'JACTION_EDIT' : ($topicId ? 'COM_JTFORUM_REPLY' : 'COM_JTFORUM_NEW_TOPIC'))); ?></summary>
        <form class="jtforum-compose mt-3" method="post" enctype="multipart/form-data" action="<?php echo $this->escape(Route::_($base, false)); ?>">
            <?php if (!$topicId || $this->editing === 0) : ?>
                <?php echo $this->discussionForm->renderField('title'); ?>
                <?php echo $this->discussionForm->renderField('alias'); ?>
				<?php echo \Joomla\CMS\Layout\LayoutHelper::render('support', [
					'fields' => $this->selectedCategory['support'] ?? [],
					'topic' => $this->topic,
					'draft' => $this->supportDraft,
				], JPATH_ADMINISTRATOR . '/components/com_jtforum/layouts'); ?>
                <?php if ($this->canTag && $this->availableTags) : ?>
                    <div class="mb-3">
                        <label class="form-label" id="jtforum-tags-label" for="jtforum-tags"><?php echo $this->escape(Text::_('COM_JTFORUM_TAGS')); ?></label>
                        <joomla-field-fancy-select placeholder="<?php echo $this->escape(Text::_('COM_JTFORUM_TAG_PLACEHOLDER')); ?>" search-placeholder="<?php echo $this->escape(Text::_('COM_JTFORUM_TAG_PLACEHOLDER')); ?>">
                        <select class="form-select" id="jtforum-tags" name="jform[tags][]" multiple size="5" aria-describedby="jtforum-tags-help" data-max-results="30">
                            <?php foreach (array_slice($this->availableTags, 0, 200, true) as $tag) : ?>
                                <option value="<?php echo $tag['id']; ?>"<?php echo in_array((int) $tag['id'], $this->selectedTags, true) ? ' selected' : ''; ?>><?php echo $this->escape($tag['path']); ?></option>
                            <?php endforeach; ?>
                        </select>
                        </joomla-field-fancy-select>
                        <div id="jtforum-tags-help" class="form-text"><?php echo $this->escape(Text::_('COM_JTFORUM_TAG_HELP')); ?></div>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
            <p class="small text-body-secondary"><?php echo $this->escape(Text::_('COM_JTFORUM_EDITOR_POLICY')); ?></p>
            <?php if ($topicId && $this->editing < 0) : ?>
                <p class="text-danger" id="jtforum-quote-limit" role="alert" tabindex="-1" hidden><?php echo $this->escape(Text::_('COM_JTFORUM_QUOTE_LIMIT')); ?></p>
            <?php endif; ?>
            <?php echo $this->discussionForm->renderField('body'); ?>
            <?php if ($this->canUpload) : ?>
                <?php
                $labels = array_map(static fn ($ext) => match ($ext) {
                    'webp' => Text::_('COM_JTFORUM_ATTACHMENT_STATIC_WEBP'),
                    'jpg' => 'JPEG',
                    'txt' => 'UTF-8 TXT',
                    default => strtoupper($ext),
                }, array_keys(array_unique($this->attachmentTypes)));
                $allowed = Text::sprintf('COM_JTFORUM_ATTACHMENT_ALLOWED', implode(', ', $labels));
                ?>
                <div class="jtforum-upload mb-3" data-jtforum-upload
                    data-error-type="<?php echo $this->escape(Text::_('COM_JTFORUM_ATTACHMENT_TYPE')); ?>"
                    data-error-empty="<?php echo $this->escape(Text::_('COM_JTFORUM_ATTACHMENT_EMPTY')); ?>"
                    data-error-count="<?php echo $this->escape(Text::sprintf('COM_JTFORUM_ATTACHMENT_TOO_MANY', $this->attachmentCount)); ?>"
                    data-error-size="<?php echo $this->escape(Text::sprintf('COM_JTFORUM_ATTACHMENT_TOO_LARGE', $this->attachmentKib)); ?>"
                    data-max-count="<?php echo $this->attachmentCount; ?>" data-max-bytes="<?php echo $this->attachmentKib * 1024; ?>">
                    <label class="form-label" for="jtforum-attachments"><span class="icon-paperclip me-2" aria-hidden="true"></span><?php echo $this->escape(Text::_('COM_JTFORUM_ATTACHMENTS')); ?></label>
                    <input type="file" class="form-control" id="jtforum-attachments" name="attachments[]" multiple
                        accept=".<?php echo $this->escape(implode(',.', array_keys($this->attachmentTypes))); ?>" aria-describedby="jtforum-attachment-help jtforum-attachment-error">
                    <p class="small mt-2 mb-1" data-jtforum-drop-hint hidden><?php echo $this->escape(Text::_('COM_JTFORUM_ATTACHMENT_DROP')); ?></p>
                    <ul class="list-unstyled small mb-1" data-jtforum-selected aria-live="polite"></ul>
                    <p class="small text-danger mb-1" id="jtforum-attachment-error" data-jtforum-error role="alert" hidden><?php echo $this->escape(Text::_('COM_JTFORUM_ATTACHMENT_LIMIT')); ?></p>
                    <div class="form-text" id="jtforum-attachment-help"><?php echo $this->escape(Text::sprintf('COM_JTFORUM_ATTACHMENT_HELP', $this->attachmentCount, $this->attachmentKib) . ' ' . $allowed); ?></div>
                </div>
            <?php endif; ?>
            <input type="hidden" name="start" value="<?php echo $this->offset; ?>">
            <input type="hidden" name="task" value="<?php echo $this->editing >= 0 ? 'discussion.edit' : ($topicId ? 'discussion.reply' : 'discussion.topic'); ?>">
            <input type="hidden" name="<?php echo $topicId ? 'topicid' : 'catid'; ?>" value="<?php echo $topicId ?: $categoryId; ?>">
            <?php echo HTMLHelper::_('form.token'); ?>
            <?php if ($this->editing >= 0) : ?>
                <input type="hidden" name="postid" value="<?php echo $this->editing; ?>">
				<input type="hidden" name="jform[revision]" value="<?php echo $this->escape($this->editRevision); ?>">
                <button type="submit" class="btn btn-primary"><?php echo Text::_('JSAVE'); ?></button>
                <a class="btn btn-secondary" href="<?php echo $this->escape(Route::_($pageUrl, false)); ?>"><?php echo Text::_('JCANCEL'); ?></a>
            <?php else : ?>
                <button type="submit" class="btn btn-primary"><?php echo $this->escape(Text::_('COM_JTFORUM_SUBMIT')); ?></button>
            <?php endif; ?>
        </form>
        </details>
    <?php endif; ?>
    <?php if ($this->attachments) : ?>
        <dialog class="jtforum-gallery" aria-label="<?php echo $this->escape(Text::_('COM_JTFORUM_GALLERY')); ?>">
            <div class="jtforum-gallery-bar">
                <bdi aria-live="polite" aria-atomic="true"></bdi>
                <a class="jtforum-save" download>
                    <span class="icon-download" aria-hidden="true"></span>
                    <?php echo $this->escape(Text::_('COM_JTFORUM_DOWNLOAD')); ?>
                </a>
                <button type="button" class="jtforum-close" autofocus aria-label="<?php echo Text::_('JCLOSE'); ?>">
                    <span class="icon-times" aria-hidden="true"></span>
                </button>
            </div>
            <div class="jtforum-stage">
                <canvas role="img" hidden></canvas>
                <span class="spinner-border" aria-hidden="true"></span>
                <span role="alert" hidden><?php echo $this->escape(Text::_('COM_JTFORUM_PREVIEW_UNAVAILABLE')); ?></span>
            </div>
            <div class="jtforum-gallery-bar">
                <button type="button" class="jtforum-previous">
                    <span class="icon-chevron-left" aria-hidden="true"></span><?php echo Text::_('JPREV'); ?>
                </button>
                <span class="jtforum-count" dir="ltr" role="status"></span>
                <button type="button" class="jtforum-next">
                    <?php echo Text::_('JNEXT'); ?><span class="icon-chevron-right" aria-hidden="true"></span>
                </button>
            </div>
        </dialog>
    <?php endif; ?>
</section>
