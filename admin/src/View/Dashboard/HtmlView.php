<?php

/**
 * @package     JTForum
 * @copyright   (C) 2026 Joomla! Türkiye
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

namespace JoomlaTR\Component\JtForum\Administrator\View\Dashboard;

use Joomla\CMS\Language\Text;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;

\defined('_JEXEC') or die;

/**
 * Render the dashboard foundation screen.
 */
final class HtmlView extends BaseHtmlView
{
    protected bool $earlyOutput = false;
    protected ?int $legacyCount = null;

    public function display($tpl = null): void
    {
        $this->getDocument()->getWebAssetManager()->useStyle('com_jtforum.foundation');
        /** @var \Joomla\CMS\Document\HtmlDocument $document */
        $document = $this->getDocument();
        $toolbar = $document->getToolbar();
        ToolbarHelper::title(Text::_('COM_JTFORUM_DASHBOARD'), 'home');
        if ($this->getCurrentUser()->authorise('core.admin', 'com_jtforum')
            || $this->getCurrentUser()->authorise('core.options', 'com_jtforum')) {
            $toolbar->preferences('com_jtforum');
        }

        if ($this->getCurrentUser()->authorise('core.admin', 'com_jtforum')) {
            /** @var \JoomlaTR\Component\JtForum\Administrator\Model\DashboardModel $model */
            $model = $this->getModel();
            $this->legacyCount = $model->getLegacyCount();
            $language = JPATH_SITE . '/language/tr-TR/localise.php';
            $this->earlyOutput = is_readable($language)
                && !is_file(JPATH_SITE . '/language/overrides/tr-TR.localise.php')
                && file_get_contents($language, false, null, 0, 5) !== '<?php';
        }

        parent::display($tpl);
    }
}
