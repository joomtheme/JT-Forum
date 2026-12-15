<?php

/**
 * @package     JTForum
 * @copyright   (C) 2026 Joomla! Türkiye
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

namespace JoomlaTR\Component\JtForum\Administrator\Helper;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/**
 * Validate small attachments. Never trust client MIME or paths.
 */
final class AttachmentPolicy
{
    public const MAX_PIXELS = 16000000;

    public const TYPES = [
        'png' => 'image/png',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'pdf' => 'application/pdf',
        'txt' => 'text/plain',
    ];

    public static function enabled(): bool
    {
        return (bool) ComponentHelper::getParams('com_jtforum')->get('attachments_enabled', 0);
    }

    public static function maxCount(): int
    {
        return max(1, min(3, (int) ComponentHelper::getParams('com_jtforum')->get('attachment_count', 3)));
    }

    public static function maxBytes(): int
    {
        return 1024 * max(1, min(1024, (int) ComponentHelper::getParams('com_jtforum')->get('attachment_kib', 1024)));
    }

    public static function validateUploads(array $files): array
    {
        $records = [];
        foreach ($files as $file) {
            if (!is_array($file) || !isset($file['error']) || !is_int($file['error'])) {
                throw new \InvalidArgumentException(Text::_('COM_JTFORUM_ATTACHMENT_INVALID'));
            }
            if ($file['error'] === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            if (count($records) >= self::maxCount() || $file['error'] !== UPLOAD_ERR_OK
                || !is_string($file['tmp_name'] ?? null) || !is_uploaded_file($file['tmp_name'])
                || !is_string($file['name'] ?? null)) {
                throw new \InvalidArgumentException(Text::_('COM_JTFORUM_ATTACHMENT_INVALID'));
            }

            // Read at most one byte beyond the configured limit.
            $bytes = file_get_contents($file['tmp_name'], false, null, 0, self::maxBytes() + 1);
            if ($bytes === false) {
                throw new \InvalidArgumentException(Text::_('COM_JTFORUM_ATTACHMENT_INVALID'));
            }
            $records[] = self::validateBytes($file['name'], $bytes, self::maxBytes());
        }

        return $records;
    }

    /** Shared limits for uploads, GD thumbnails and browser rasterization. */
    public static function imageSize(string $bytes, string $mime): ?array
    {
        if (!in_array($mime, ['image/png', 'image/jpeg'], true) || strlen($bytes) > 1048576) {
            return null;
        }
        $info = @getimagesizefromstring($bytes);
        if (!$info || ($info['mime'] ?? '') !== $mime || $info[0] < 1 || $info[1] < 1
            || $info[0] > 4096 || $info[1] > 4096 || $info[0] * $info[1] > self::MAX_PIXELS) {
            return null;
        }

        return [$info[0], $info[1]];
    }

    public static function validateBytes(string $name, string $bytes, int $limit): array
    {
        if (!mb_check_encoding($name, 'UTF-8') || strlen($name) > 180
            || preg_match('/[\p{C}\/\\\\]/u', $name) !== 0
            || preg_match('/\.(?:php\d*|phtml|phar|cgi|exe|js|html?|svg)\./i', $name)
            || trim($name) !== $name || str_starts_with($name, '.')
            || strlen($bytes) === 0 || strlen($bytes) > min(1048576, $limit)) {
            throw new \InvalidArgumentException(Text::_('COM_JTFORUM_ATTACHMENT_INVALID'));
        }
        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($bytes);
        if (!isset(self::TYPES[$ext]) || self::TYPES[$ext] !== $mime) {
            throw new \InvalidArgumentException(Text::_('COM_JTFORUM_ATTACHMENT_INVALID'));
        }
        if (in_array($mime, ['image/png', 'image/jpeg'], true) && !self::imageSize($bytes, $mime)) {
            throw new \InvalidArgumentException(Text::_('COM_JTFORUM_ATTACHMENT_INVALID'));
        }
        if ($mime === 'text/plain' && (!mb_check_encoding($bytes, 'UTF-8') || str_contains($bytes, "\0"))) {
            throw new \InvalidArgumentException(Text::_('COM_JTFORUM_ATTACHMENT_INVALID'));
        }

        return [
            'name' => $name,
            'mime' => $mime,
            'size_bytes' => strlen($bytes),
            'digest' => hash('sha256', $bytes),
            'bytes' => $bytes,
        ];
    }
}
