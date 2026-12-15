<?php

/**
 * @package     JTForum
 * @copyright   (C) 2026 Joomla! Türkiye
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

\defined('_JEXEC') or die;

$params = ComponentHelper::getParams('com_jtforum');
$topic = $this->topic;
$total = $topic['total'];
$base = 'index.php?option=com_jtforum&view=forum&topicid=' . (int) $topic['id'];
$link = function (int $index, int $id) use ($base): string {
    $start = intdiv(max(0, $index), $this->pageSize) * $this->pageSize;

    return $this->escape(Route::_($base . '&start=' . $start, false)) . '#jtforum-post-' . $id;
};
$date = fn (string $value) => $this->escape(HTMLHelper::_('date', $value, Text::_('DATE_FORMAT_LC4')));
$label = fn (string $key) => $this->escape(Text::_('COM_JTFORUM_' . $key));
?>
<aside class="jtforum-rail" aria-label="<?php echo $label('TIMELINE'); ?>">
<?php

if ($total > 1 && $params->get('show_timeline', 1))
{
	?>
        <nav class="jtforum-timeline" aria-label="<?php echo $label('TIMELINE'); ?>">
            <a href="<?php echo $link(0, 0); ?>"><?php echo $label('FIRST_POST'); ?>
                <small><?php echo $date($topic['created']); ?></small>
            </a>
            <div class="jtforum-position">
                <progress max="<?php echo $total; ?>" value="1" aria-label="<?php echo $label('POSITION'); ?>"></progress>
                <bdi><strong>1</strong> / <?php echo $total; ?></bdi>
            </div>
            <?php if ($this->offset) : ?>
                <a href="<?php echo $this->escape(Route::_($base . '&start=' . ($this->offset - $this->pageSize), false)); ?>#jtforum-replies"><?php echo Text::_('JPREV'); ?></a>
            <?php endif; ?>
            <?php if ($this->hasMore) : ?>
                <a href="<?php echo $this->escape(Route::_($base . '&start=' . ($this->offset + $this->pageSize), false)); ?>#jtforum-replies"><?php echo Text::_('JNEXT'); ?></a>
            <?php endif; ?>
            <a href="<?php echo $link($total - 2, $topic['last_id']); ?>"><?php echo $label('LAST_POST'); ?>
                <small><?php echo $date($topic['last_date']); ?></small>
            </a>
        </nav>
	<?php
}
?>
    <?php if ($topic['solution_index'] !== null) : ?>
        <a class="jtforum-answer" href="<?php echo $link($topic['solution_index'], $topic['accepted_post_id']); ?>">
            <span class="icon-check-circle" aria-hidden="true"></span>
            <?php echo $label('SOLVED'); ?> #<?php echo $topic['solution_index'] + 2; ?>
        </a>
    <?php endif; ?>
    <?php if ($params->get('show_contents', 1)) : ?>
        <details class="jtforum-contents" hidden>
            <summary><?php echo $label('CONTENTS'); ?></summary>
            <nav aria-label="<?php echo $label('CONTENTS'); ?>"></nav>
        </details>
    <?php endif; ?>
</aside>
