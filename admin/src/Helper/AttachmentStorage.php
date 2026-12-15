<?php

/**
 * @package     JTForum
 * @copyright   (C) 2026 Joomla! Türkiye
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

namespace JoomlaTR\Component\JtForum\Administrator\Helper;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Log\Log;
use Joomla\Database\DatabaseInterface;

\defined('_JEXEC') or die;

/**
 * Private storage on a local POSIX filesystem. No public URLs or user-supplied filenames.
 */
final class AttachmentStorage
{
    private static function within(string $path, string $parent): bool
    {
        return $path === $parent || str_starts_with($path, rtrim($parent, '/') . '/');
    }

    public static function directory(bool $create = false): string
    {
        $site = realpath(JPATH_ROOT);
        $documentRoot = Factory::getApplication()->getInput()->server->getString('DOCUMENT_ROOT', '');
        // The CLI scheduler has no HTTP server. Require an explicit web root on that path.
        if (PHP_SAPI === 'cli' && $documentRoot === '') {
            $documentRoot = (string) getenv('JTFORUM_DOCUMENT_ROOT');
            if (!str_starts_with($documentRoot, '/')) {
                throw new \RuntimeException(Text::_('COM_JTFORUM_STORAGE_UNAVAILABLE'));
            }
        }
        $web = $documentRoot !== '' ? realpath($documentRoot) : false;
        if (DIRECTORY_SEPARATOR !== '/' || $site === false || $web === false || $web === '/') {
            throw new \RuntimeException(Text::_('COM_JTFORUM_STORAGE_UNAVAILABLE'));
        }
        $base = trim((string) ComponentHelper::getParams('com_jtforum')->get('attachment_storage_base', ''));
        $base = $base === '' ? dirname($site) : $base;
        if (!str_starts_with($base, '/') || !is_dir($base)) {
            throw new \RuntimeException(Text::_('COM_JTFORUM_STORAGE_UNAVAILABLE'));
        }
        $base = realpath($base);
        if ($base === false) {
            throw new \RuntimeException(Text::_('COM_JTFORUM_STORAGE_UNAVAILABLE'));
        }
        $directory = rtrim($base, '/') . '/jtforum-private-' . substr(hash('sha256', $site), 0, 24);
        foreach ([$site, $web] as $root) {
            if (self::within($directory, $root) || self::within($root, $directory)) {
                throw new \RuntimeException(Text::_('COM_JTFORUM_STORAGE_UNAVAILABLE'));
            }
        }
        if ($create && !is_dir($directory) && !is_link($directory)) {
            @mkdir($directory, 0700);
        }
        clearstatcache(true, $directory);
        if (is_link($directory) || realpath($directory) !== $directory || !is_dir($directory)
            || (fileperms($directory) & 0077) !== 0 || !is_readable($directory)
            || ($create && !is_writable($directory))) {
            throw new \RuntimeException(Text::_('COM_JTFORUM_STORAGE_UNAVAILABLE'));
        }

        return $directory;
    }

    private static function path(string $key, bool $create = false): string
    {
        if (preg_match('/\A[a-f0-9]{64}\z/D', $key) !== 1) {
            throw new \RuntimeException(Text::_('COM_JTFORUM_STORAGE_UNAVAILABLE'));
        }

        return self::directory($create) . '/' . $key;
    }

    public static function verify(string $bytes, int $size, string $digest): string
    {
        if ($size < 1 || $size > 1048576 || strlen($bytes) !== $size
            || !hash_equals($digest, hash('sha256', $bytes))) {
            throw new \RuntimeException(Text::_('COM_JTFORUM_STORAGE_UNAVAILABLE'));
        }

        return $bytes;
    }

    public static function write(string $bytes, int $size, string $digest): string
    {
        self::verify($bytes, $size, $digest);
        $key = bin2hex(random_bytes(32));
        $path = self::path($key, true);
        $handle = @fopen($path, 'xb');
        if ($handle === false) {
            throw new \RuntimeException(Text::_('COM_JTFORUM_STORAGE_UNAVAILABLE'));
        }
        try {
            if (!chmod($path, 0600) || fwrite($handle, $bytes) !== $size || !fflush($handle)
                || (function_exists('fsync') && !fsync($handle))) {
                throw new \RuntimeException(Text::_('COM_JTFORUM_STORAGE_UNAVAILABLE'));
            }
        } catch (\Throwable $error) {
            fclose($handle);
            @unlink($path);
            throw $error;
        }
        fclose($handle);
        try {
            self::read($key, $size, $digest);
        } catch (\Throwable $error) {
            @unlink($path);
            throw $error;
        }

        return $key;
    }

    public static function read(string $key, int $size, string $digest): string
    {
        $path = self::path($key);
        clearstatcache(true, $path);
        if ($size < 1 || $size > 1048576 || is_link($path) || !is_file($path)
            || (fileperms($path) & 0077) !== 0 || filesize($path) !== $size) {
            throw new \RuntimeException(Text::_('COM_JTFORUM_STORAGE_UNAVAILABLE'));
        }
        $before = lstat($path);
        $stream = @fopen($path, 'rb');
        if (!$stream) {
            throw new \RuntimeException(Text::_('COM_JTFORUM_STORAGE_UNAVAILABLE'));
        }
        try {
            $actual = fstat($stream);
            if (!$before || !$actual || $before['ino'] !== $actual['ino'] || $before['dev'] !== $actual['dev']
                || $actual['nlink'] !== 1 || ($actual['mode'] & 0170077) !== 0100000) {
                throw new \RuntimeException(Text::_('COM_JTFORUM_STORAGE_UNAVAILABLE'));
            }
            $bytes = stream_get_contents($stream, $size + 1);
        } finally {
            fclose($stream);
        }
        if ($bytes === false) {
            throw new \RuntimeException(Text::_('COM_JTFORUM_STORAGE_UNAVAILABLE'));
        }

        return self::verify($bytes, $size, $digest);
    }

    /**
     * Compatibility reader for 0.7.0 payloads. JED review: this is user file
     * data only, not executable code or obfuscation. Remove after migration
     * compatibility is no longer required.
     */
    public static function readLegacy(string $payload, int $size, string $digest): string
    {
        if ($size < 1 || $size > 1048576 || strlen($payload) !== 4 * (int) ceil($size / 3)) {
            throw new \RuntimeException(Text::_('COM_JTFORUM_STORAGE_UNAVAILABLE'));
        }
        $bytes = base64_decode($payload, true);
        if ($bytes === false) {
            throw new \RuntimeException(Text::_('COM_JTFORUM_STORAGE_UNAVAILABLE'));
        }

        return self::verify($bytes, $size, $digest);
    }

    /** Mark only explicitly detached keys. Never sweep unrelated files on a shared host. */
    public static function retire(DatabaseInterface $db, array $keys): void
    {
        foreach (array_unique($keys) as $key) {
            if ($key !== '') {
                $row = (object) ['storage_key' => $key];
                $db->insertObject('#__jtforum_cleanup', $row);
            }
        }
    }

    public static function cleanup(DatabaseInterface $db): bool
    {
        $success = true;
        $query = $db->createQuery()->select('storage_key')->from($db->quoteName('#__jtforum_cleanup'))
            ->where('NOT EXISTS (SELECT 1 FROM #__jtforum_attachments a WHERE a.storage_key = #__jtforum_cleanup.storage_key)');
        foreach ($db->setQuery($query, 0, 100)->loadColumn() as $key) {
            if (self::remove($key)) {
                $delete = $db->createQuery()->delete($db->quoteName('#__jtforum_cleanup'))
                    ->where('storage_key = :key')->bind(':key', $key);
                $db->setQuery($delete)->execute();
            } else {
                $success = false;
            }
        }

        return $success;
    }

    public static function remove(string $key): bool
    {
        if ($key === '') {
            return true;
        }
        try {
            $path = self::path($key);
            if (is_link($path) || (file_exists($path) && (!is_file($path) || !@unlink($path)))) {
                throw new \RuntimeException('Attachment cleanup failed');
            }
        } catch (\Throwable $error) {
            Log::add('Private attachment cleanup failed; inspect storage manually.', Log::WARNING, 'com_jtforum');

            return false;
        }

        return true;
    }
}
