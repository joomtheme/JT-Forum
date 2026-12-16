<?php

/**
 * @package     JTForum
 * @copyright   (C) 2026 Joomla! Türkiye
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

namespace JoomlaTR\Component\JtForum\Administrator\Helper;

use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/**
 * Serve only newly rasterized JPEG thumbnails, never inline original uploads.
 */
final class AttachmentPreview
{
    public static function available(): bool
    {
        return function_exists('imagetypes') && (imagetypes() & IMG_JPG) !== 0
            && function_exists('imagefill') && function_exists('imagecolorallocate')
            && function_exists('imagecreatefromstring') && function_exists('imagejpeg')
            && function_exists('imagecreatetruecolor') && function_exists('imagecopyresampled');
    }

    public static function supports(string $mime): bool
    {
        return self::available() && ($mime === 'image/jpeg'
            || ($mime === 'image/webp' && AttachmentPolicy::webpAvailable())
            || ($mime === 'image/png' && (imagetypes() & IMG_PNG) !== 0));
    }

    public static function thumbnail(string $bytes, string $mime): string
    {
        if (!self::supports($mime)) {
            throw new \RuntimeException(Text::_('COM_JTFORUM_ATTACHMENT_NOT_FOUND'), 404);
        }
        $info = AttachmentPolicy::imageSize($bytes, $mime);
        if (!$info) {
            throw new \RuntimeException(Text::_('COM_JTFORUM_ATTACHMENT_NOT_FOUND'), 404);
        }
        $source = AttachmentPolicy::decodeImage($bytes, $info);
        if (!$source) {
            throw new \RuntimeException(Text::_('COM_JTFORUM_ATTACHMENT_NOT_FOUND'), 404);
        }
        $scale = min(1, 480 / $info[0], 320 / $info[1]);
        $width = max(1, (int) floor($info[0] * $scale));
        $height = max(1, (int) floor($info[1] * $scale));
        $target = imagecreatetruecolor($width, $height);
        if (!$target) {
            throw new \RuntimeException(Text::_('COM_JTFORUM_ATTACHMENT_NOT_FOUND'), 404);
        }
        imagefill($target, 0, 0, imagecolorallocate($target, 255, 255, 255));
        if (!imagecopyresampled($target, $source, 0, 0, 0, 0, $width, $height, $info[0], $info[1])) {
            throw new \RuntimeException(Text::_('COM_JTFORUM_ATTACHMENT_NOT_FOUND'), 404);
        }
        ob_start();
        try {
            $ok = imagejpeg($target, null, 82);
            $output = ob_get_contents();
        } finally {
            ob_end_clean();
        }
        if (!$ok || !is_string($output) || $output === '') {
            throw new \RuntimeException(Text::_('COM_JTFORUM_ATTACHMENT_NOT_FOUND'), 404);
        }

        return $output;
    }
}
