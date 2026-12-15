<?php

/**
 * @package     JTForum
 * @copyright   (C) 2026 Joomla! Türkiye
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

namespace JoomlaTR\Component\JtForum\Administrator\Helper;

use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

final class AttachmentSize
{
    public static function format(int $bytes): string
    {
        if ($bytes >= 1048576) {
            return Text::sprintf('COM_JTFORUM_ATTACHMENT_MIB', $bytes / 1048576);
        }
        if ($bytes >= 1024) {
            return Text::sprintf('COM_JTFORUM_ATTACHMENT_KIB', $bytes / 1024);
        }

        return Text::sprintf('COM_JTFORUM_ATTACHMENT_BYTES', $bytes);
    }
}
