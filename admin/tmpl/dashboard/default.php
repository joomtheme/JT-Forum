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

$moderation = 'index.php?option=com_jtforum&view=moderation&filter[reports]=';
$cards = [
	['comments', 'MOD_ALL', 'TOPICS_DESCRIPTION', 'MANAGE_TOPICS', $moderation],
	['flag', 'MOD_REPORTS', 'REPORTS_DESCRIPTION', 'REVIEW_REPORTS', $moderation . '1'],
	['folder', 'MENU_CATEGORIES', 'CATEGORIES_DESCRIPTION', 'MANAGE_CATEGORIES',
		'index.php?option=com_categories&view=categories&extension=com_jtforum'],
];

?>
<div class="jtforum">
    <?php if ($this->earlyOutput) : ?>
        <div class="alert alert-warning" role="alert"><?php echo $this->escape(Text::_('COM_JTFORUM_EARLY_OUTPUT')); ?></div>
    <?php endif; ?>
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
	<div class="row row-cols-1 row-cols-lg-3 g-3">
		<?php foreach ($cards as [$icon, $title, $description, $action, $url]) : ?>
			<div class="col">
				<section class="card h-100">
					<div class="card-body d-flex flex-column align-items-start">
						<h2 class="h5 card-title">
							<span class="icon-<?php echo $icon; ?> me-2" aria-hidden="true"></span>
							<?php echo $this->escape(Text::_('COM_JTFORUM_' . $title)); ?>
						</h2>
						<p class="card-text"><?php echo $this->escape(Text::_('COM_JTFORUM_' . $description)); ?></p>
						<a class="btn btn-primary mt-auto" href="<?php echo $this->escape(Route::_($url, false)); ?>">
							<?php echo $this->escape(Text::_('COM_JTFORUM_' . $action)); ?>
						</a>
					</div>
				</section>
			</div>
		<?php endforeach; ?>
	</div>
</div>
