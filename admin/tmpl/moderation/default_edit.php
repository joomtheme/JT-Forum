<?php

/**
 * @package     JTForum
 * @copyright   (C) 2026 Joomla! Türkiye
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Router\Route;

\defined('_JEXEC') or die;

$url = Route::_('index.php?option=com_jtforum&view=moderation', false);
?>
<form id="adminForm" name="adminForm" class="form-validate" method="post" action="<?php echo $this->escape($url); ?>">
    <div class="main-card p-3">
        <?php if (!$this->editing) : ?>
            <?php echo $this->editForm->renderField('title'); ?>
        <?php endif; ?>
        <?php echo $this->editForm->renderField('body'); ?>
    </div>
    <input type="hidden" name="task" value="">
    <input type="hidden" name="topicid" value="<?php echo (int) $this->topic['id']; ?>">
    <input type="hidden" name="postid" value="<?php echo $this->editing; ?>">
    <input type="hidden" name="start" value="<?php echo $this->offset; ?>">
    <?php echo HTMLHelper::_('form.token'); ?>
</form>
