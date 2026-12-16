<?php

/**
 * @package     JTForum
 * @copyright   (C) 2026 Joomla! Türkiye
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

\defined('_JEXEC') or die;

$baseUrl = 'index.php?option=com_jtforum&view=forum';
$selectedId = $this->selectedCategory['id'] ?? 0;
$params = Joomla\CMS\Component\ComponentHelper::getParams('com_jtforum');
$showSearch = $params->get('show_search', 1) && Joomla\CMS\Component\ComponentHelper::isEnabled('com_finder');
$home = !$this->topic && !$selectedId && !$this->offset && !$this->tagId && $this->filter === 'home';
$directory = !$this->topic && $this->filter === 'categories';
$links = ['home' => 'home', 'all' => 'comments', 'categories' => 'folder-open', 'latest' => 'clock',
    'popular' => 'star', 'solved' => 'check-circle', 'unsolved' => 'question-circle'];
if (!$this->getCurrentUser()->guest) {
    $links += ['followedtopics' => 'bookmark', 'followedcategories' => 'star'];
}
$url = fn (string $query) => $this->escape(Route::_($baseUrl . $query, false));
$label = fn (string $key) => $this->escape(Text::_('COM_JTFORUM_' . strtoupper($key)));
$appearance = $params->get('appearance', 'auto');
?>
<div data-appearance="<?php echo $this->escape($appearance); ?>"
    <?php if (in_array($appearance, ['light', 'dark'], true)) : ?>data-bs-theme="<?php echo $appearance; ?>"<?php endif; ?>
    data-accent="<?php echo $this->escape($params->get('accent', 'ocean')); ?>"
    data-surface="<?php echo $this->escape($params->get('surface', 'neutral')); ?>"
    data-sidebar="<?php echo $this->escape($params->get('sidebar', 'tinted')); ?>"
    data-radius="<?php echo $this->escape($params->get('radius', 'soft')); ?>"
    class="jtforum jtforum-frontend<?php echo $params->get('compact') ? ' jtforum-compact' : ''; ?>">
    <div class="jtforum-layout">
        <?php if ($params->get('show_sidebar', 1)) : ?>
        <details class="jtforum-drawer<?php echo $params->get('compact_sidebar') ? ' jtforum-dense' : ''; ?>" open>
            <summary><span class="icon-menu" aria-hidden="true"></span> <?php echo $label('navigation'); ?></summary>
            <nav class="jtforum-sidebar" aria-label="<?php echo $label('navigation'); ?>">
                <?php foreach ($links as $key => $icon) : ?>
                    <a class="jtforum-nav-link" href="<?php echo $url($key === 'home' ? '' : '&filter=' . $key); ?>"
                        <?php if (!$selectedId && !$this->tagId && $this->filter === $key) : ?>aria-current="page"<?php endif; ?>>
                        <span class="icon-<?php echo $icon; ?>" aria-hidden="true"></span>
                        <?php echo $label($key); ?>
                    </a>
                <?php endforeach; ?>
                <details class="jtforum-navigation-group" open>
                    <summary><?php echo $label('categories'); ?></summary>
                    <ul class="list-unstyled mb-0">
                        <?php foreach ($this->categories as $category) : ?>
                            <li<?php if ($category['depth']) : ?> class="jtforum-child-category"<?php endif; ?>>
                                <a class="jtforum-nav-link" href="<?php echo $url('&catid=' . $category['id']); ?>"
                                    <?php if ($selectedId === $category['id']) : ?>aria-current="location"<?php endif; ?>>
                                    <span class="jtforum-<?php echo $category['tone']; ?> icon-<?php echo $category['icon']; ?>" aria-hidden="true"></span>
                                    <?php echo $this->escape($category['title']); ?>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </details>
				<?php if ($this->availableTags && $params->get('show_sidebar_tags', 1)) : ?>
                    <details class="jtforum-navigation-group">
                        <summary><?php echo $label('tags'); ?></summary>
                        <?php foreach ($this->availableTags as $tag) : ?>
                            <a class="jtforum-nav-link" href="<?php echo $url('&tagid=' . $tag['id']); ?>"
                                <?php if ($this->tagId === $tag['id']) : ?>aria-current="page"<?php endif; ?>>
                                <?php echo $this->escape($tag['path']); ?>
                            </a>
                        <?php endforeach; ?>
                    </details>
                <?php endif; ?>
            </nav>
        </details>
        <?php endif; ?>

        <div class="jtforum-content">
            <div class="jtforum-tools">
                <?php if ($showSearch) : ?>
					<div class="jtforum-search-area">
						<form class="jtforum-search input-group" role="search" action="<?php echo Route::_('index.php'); ?>" method="get">
							<input type="hidden" name="option" value="com_finder">
							<input type="hidden" name="view" value="search">
							<label class="visually-hidden" for="jtforum-query"><?php echo $label('search_site'); ?></label>
							<input id="jtforum-query" type="search" class="form-control" name="q" required
								placeholder="<?php echo $label('search_site'); ?>">
							<button class="btn btn-primary" type="submit">
								<span class="icon-search" aria-hidden="true"></span> <?php echo Text::_('JSEARCH_FILTER_SUBMIT'); ?>
							</button>
						</form>
						<details class="jtforum-search-help small">
							<summary><?php echo $label('search_help'); ?></summary>
							<p><?php echo $label('search_scope'); ?></p>
						</details>
					</div>
                <?php endif; ?>
                <?php if ($this->guestLogin && !$this->topic) : ?>
                    <a class="jtforum-invite jtforum-ask" href="<?php echo $this->escape($this->guestLogin); ?>">
                        <span class="icon-lock" aria-hidden="true"></span>
                        <?php echo $label('login_to_ask'); ?>
                    </a>
                <?php elseif ($this->postingCategories) : ?>
                    <details class="jtforum-create">
                        <summary class="btn btn-primary"><span class="icon-plus" aria-hidden="true"></span> <?php echo $label('new_topic'); ?></summary>
                        <p class="mt-2"><?php echo $label('select_category'); ?></p>
                        <?php foreach ($this->postingCategories as $category) : ?>
                            <a class="jtforum-nav-link" href="<?php echo $url('&catid=' . $category['id'] . '&compose=1'); ?>#jtforum-editor"><?php echo $this->escape($category['path']); ?></a>
                        <?php endforeach; ?>
                    </details>
                <?php endif; ?>
            </div>
            <header class="jtforum-header">
                <h1 class="h2" id="jtforum-section-title">
                    <?php if ($this->topic) : ?>
                        <?php echo $this->escape($this->topic['title']); ?>
                    <?php elseif ($home && $params->get('show_welcome', 1)) : ?>
                        <?php echo $this->escape($params->get('welcome') ?: Text::_('COM_JTFORUM_WELCOME')); ?>
                    <?php else : ?>
                        <?php echo $this->escape($this->selectedCategory['path'] ?? Text::_($directory ? 'COM_JTFORUM_CATEGORIES' : 'COM_JTFORUM_FORUM')); ?>
                    <?php endif; ?>
                </h1>
				<?php if ($this->topic) : ?>
					<?php echo \Joomla\CMS\Layout\LayoutHelper::render('support', [
						'fields' => $this->selectedCategory['support'] ?? [],
						'topic' => $this->topic,
					], JPATH_ADMINISTRATOR . '/components/com_jtforum/layouts'); ?>
				<?php endif; ?>
                <?php if ($home && $params->get('show_welcome', 1) && $params->get('intro')) : ?>
                    <p><?php echo $this->escape($params->get('intro')); ?></p>
                <?php endif; ?>
            </header>

            <?php if (!$this->topic && $this->children) : ?>
                <ul class="jtforum-category-grid list-unstyled">
                    <?php foreach ($this->children as $category) : ?>
                        <?php $stats = $this->stats[$category['id']] ?? []; ?>
                        <li>
                            <a class="jtforum-category-card" href="<?php echo $url('&catid=' . $category['id']); ?>">
                                <span class="jtforum-mark jtforum-<?php echo $category['tone']; ?> icon-<?php echo $category['icon']; ?>" aria-hidden="true"></span>
                                <span><?php echo $this->escape($directory ? $category['path'] : $category['title']); ?></span>
                                <?php if ($directory && $category['description']) : ?>
                                    <span class="small fw-normal"><?php echo $this->escape($category['description']); ?></span>
                                <?php endif; ?>
                                <span class="small fw-normal">
                                    <?php echo $label('topics'); ?> · <?php echo (int) ($stats['topics'] ?? 0); ?>
                                    &nbsp; <?php echo $label('replies'); ?> · <?php echo (int) ($stats['replies'] ?? 0); ?>
                                </span>
                                <?php if ($directory && isset($stats['activity'])) : ?>
                                    <span class="small fw-normal"><?php echo $label('activity'); ?> · <?php echo $this->escape(Joomla\CMS\HTML\Helpers\Date::relative($stats['activity'])); ?></span>
                                <?php endif; ?>
                            </a>
                            <?php if ($directory && isset($stats['id'])) : ?>
                                <a class="jtforum-latest small" href="<?php echo $url('&topicid=' . (int) $stats['id']); ?>">
                                    <span class="icon-comments" aria-hidden="true"></span>
                                    <?php echo $this->escape($stats['title']); ?>
                                </a>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php elseif (!$this->categories) : ?>
                <p><?php echo $label('no_categories'); ?></p>
            <?php endif; ?>

            <?php if (!$directory) : ?>
                <div class="jtforum-thread">
                    <?php if ($this->topic && ($params->get('show_timeline', 1) || $params->get('show_contents', 1))) : ?>
                        <?php echo $this->loadTemplate('timeline'); ?>
                    <?php endif; ?>
                    <?php echo $this->loadTemplate('discussions'); ?>
                </div>
            <?php endif; ?>
        </div>
<?php

if ($params->get('show_credit', 1))
{
	?>
			<p class="jtforum-credit">
				<a href="https://github.com/joomtheme/JT-Forum" target="_blank" rel="noopener noreferrer"
					aria-label="<?php echo $label('credit_link'); ?>"><?php echo $label('forum'); ?></a>
				· <?php echo $label('credit_description'); ?>
			</p>
	<?php
}

?>
    </div>
</div>
