<?php

/**
 * @package     JTForum
 * @copyright   (C) 2026 Joomla! Türkiye
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Installer\InstallerAdapter;
use Joomla\CMS\Installer\InstallerScriptInterface;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Log\Log;
use Joomla\Database\DatabaseAwareInterface;
use Joomla\Database\DatabaseAwareTrait;

\defined('_JEXEC') or die;

return new class implements InstallerScriptInterface, DatabaseAwareInterface {
    use DatabaseAwareTrait;

    public function preflight(string $type, InstallerAdapter $adapter): bool
    {
        if ($type === 'uninstall') {
            if ((int) ComponentHelper::getParams('com_jtforum')->get('allow_uninstall', 0) !== 1) {
                Log::add(Text::_('PKG_JTFORUM_PROTECTED'), Log::WARNING, 'jerror');

                return false;
            }

            return true;
        }

        return (version_compare(PHP_VERSION, '8.3.0', '>=') && version_compare(JVERSION, '6.2.2', '>='));
    }

    public function install(InstallerAdapter $adapter): bool
    {
        return true;
    }

    public function update(InstallerAdapter $adapter): bool
    {
        return true;
    }

    public function uninstall(InstallerAdapter $adapter): bool
    {
        return true;
    }

    public function postflight(string $type, InstallerAdapter $adapter): bool
    {
        // Preserve the administrator's plugin choices on upgrades.
        if ($type !== 'install') {
            return true;
        }
        $db = $this->getDatabase();
        try {
            foreach (['content' => 'jtforumguard', 'privacy' => 'jtforum', 'user' => 'jtforum',
                'task' => 'jtforum', 'finder' => 'jtforum'] as $folder => $element) {
                $query = $db->createQuery()->update($db->quoteName('#__extensions'))->set('enabled = 1')
                    ->where("type = 'plugin' AND folder = :folder AND element = :element")
                    ->bind(':folder', $folder)->bind(':element', $element);
                $db->setQuery($query)->execute();
                $query = $db->createQuery()->select('enabled')->from($db->quoteName('#__extensions'))
                    ->where("type = 'plugin' AND folder = :folder AND element = :element")
                    ->bind(':folder', $folder)->bind(':element', $element);
                if ((int) $db->setQuery($query)->loadResult() !== 1) {
                    throw new \RuntimeException('Integration plugin not enabled');
                }
            }
        } catch (\Throwable $error) {
            Log::add(Text::_('PKG_JTFORUM_GUARD_WARNING'), Log::ERROR, 'jerror');

            return false;
        }

        return true;
    }
};
