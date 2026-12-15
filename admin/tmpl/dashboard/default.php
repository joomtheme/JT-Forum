<?php

/**
 * @package     JTForum
 * @copyright   (C) 2026 Joomla! Türkiye
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

\defined('_JEXEC') or die;
?>
<div class="jtforum">
    <?php if ($this->earlyOutput) : ?>
        <div class="alert alert-warning" role="alert"><?php echo $this->escape(Text::_('COM_JTFORUM_EARLY_OUTPUT')); ?></div>
    <?php endif; ?>
    <ul class="list-group mb-3">
        <?php foreach (['COM_JTFORUM_MOD_ALL' => '', 'COM_JTFORUM_MOD_REPORTS' => '1'] as $label => $reports) : ?>
            <li class="list-group-item">
                <a href="<?php echo $this->escape(Route::_('index.php?option=com_jtforum&view=moderation&filter[reports]=' . $reports, false)); ?>">
                    <?php echo $this->escape(Text::_($label)); ?>
                </a>
            </li>
        <?php endforeach; ?>
    </ul>
    <?php if ($this->legacyCount !== null && $this->legacyCount > 0) : ?>
        <section class="card mb-3">
            <div class="card-body">
                <h3 class="h5"><?php echo $this->escape(Text::_('COM_JTFORUM_STORAGE_MIGRATION')); ?></h3>
                <p><?php echo $this->escape(Text::sprintf('COM_JTFORUM_STORAGE_LEGACY', $this->legacyCount)); ?></p>
                <p><?php echo $this->escape(Text::_('COM_JTFORUM_STORAGE_MIGRATION_HELP')); ?></p>
                <form method="post" action="<?php echo $this->escape(Route::_('index.php?option=com_jtforum', false)); ?>">
                    <input type="hidden" name="task" value="storage.migrate">
                    <?php echo HTMLHelper::_('form.token'); ?>
                    <button type="submit" class="btn btn-primary"><?php echo $this->escape(Text::_('COM_JTFORUM_STORAGE_MIGRATE')); ?></button>
                </form>
            </div>
        </section>
    <?php endif; ?>
    <div class="row g-3">
        <div class="col-12 col-md-6 col-xl-4">
            <div class="card h-100">
                <div class="card-body">
                    <h3 class="h5 card-title">
                        <span class="icon-folder me-2" aria-hidden="true"></span>
                        <?php echo $this->escape(Text::_('COM_JTFORUM_MENU_CATEGORIES')); ?>
                    </h3>
                    <p class="card-text"><?php echo $this->escape(Text::_('COM_JTFORUM_CATEGORIES_DESCRIPTION')); ?></p>
                    <a class="btn btn-primary" href="<?php echo $this->escape(Route::_('index.php?option=com_categories&view=categories&extension=com_jtforum', false)); ?>">
                        <?php echo $this->escape(Text::_('COM_JTFORUM_MANAGE_CATEGORIES')); ?>
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
