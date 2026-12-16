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
 *
 * @since  1.0.1
 */
final class AttachmentPolicy
{
	public const MAX_PIXELS = 16000000;

	public const TYPES = [
		'png' => 'image/png',
		'jpg' => 'image/jpeg',
		'jpeg' => 'image/jpeg',
		'webp' => 'image/webp',
		'pdf' => 'application/pdf',
		'txt' => 'text/plain',
	];

	public const IMAGES = ['image/png', 'image/jpeg', 'image/webp'];

	/**
	 * Return the effective upload list. A JPEG switch covers both extensions.
	 *
	 * @return  array
	 */
	public static function allowedTypes(): array
	{
		$params = ComponentHelper::getParams('com_jtforum');
		$allowed = [];

		foreach (self::TYPES as $extension => $mime)
		{
			$key = $extension === 'jpg' ? 'jpeg' : $extension;

			if ((int) $params->get('attachment_' . $key, 1) !== 1)
			{
				continue;
			}

			if ($key === 'webp' && !self::webpAvailable())
			{
				continue;
			}

			$allowed[$extension] = $mime;
		}

		return $allowed;
	}

	/**
	 * Check the server decoder before offering WebP.
	 *
	 * @return  boolean
	 */
	public static function webpAvailable(): bool
	{
		return function_exists('imagecreatefromstring') && function_exists('imagetypes')
			&& defined('IMG_WEBP') && (imagetypes() & IMG_WEBP) !== 0;
	}

	/**
	 * Check whether attachment handling is enabled.
	 *
	 * @return  boolean
	 */
	public static function enabled(): bool
	{
		return (bool) ComponentHelper::getParams('com_jtforum')->get('attachments_enabled', 0);
	}

	/**
	 * Get the configured per-message file limit.
	 *
	 * @return  integer
	 */
	public static function maxCount(): int
	{
		return max(1, min(3, (int) ComponentHelper::getParams('com_jtforum')->get('attachment_count', 3)));
	}

	/**
	 * Get the configured file size limit in bytes.
	 *
	 * @return  integer
	 */
	public static function maxBytes(): int
	{
		return 1024 * max(1, min(1024, (int) ComponentHelper::getParams('com_jtforum')->get('attachment_kib', 1024)));
	}

	/**
	 * Validate a batch of uploaded files before storage.
	 *
	 * @param   array  $files  Files received by Joomla.
	 *
	 * @return  array
	 */
	public static function validateUploads(array $files): array
	{
		$records = [];

		foreach ($files as $file)
		{
			if (!is_array($file) || !isset($file['error']) || !is_int($file['error']))
			{
				throw new \InvalidArgumentException(Text::_('COM_JTFORUM_ATTACHMENT_INVALID'));
			}

			if ($file['error'] === UPLOAD_ERR_NO_FILE)
			{
				continue;
			}

			if (count($records) >= self::maxCount())
			{
				throw new \InvalidArgumentException(Text::sprintf('COM_JTFORUM_ATTACHMENT_TOO_MANY', self::maxCount()));
			}

			if (in_array($file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true))
			{
				throw new \InvalidArgumentException(Text::_('COM_JTFORUM_ATTACHMENT_SERVER_SIZE'));
			}

			if ($file['error'] !== UPLOAD_ERR_OK
				|| !is_string($file['tmp_name'] ?? null) || !is_uploaded_file($file['tmp_name'])
				|| !is_string($file['name'] ?? null))
			{
				throw new \InvalidArgumentException(Text::_('COM_JTFORUM_ATTACHMENT_INVALID'));
			}

			// Read at most one byte beyond the configured limit.
			$bytes = file_get_contents($file['tmp_name'], false, null, 0, self::maxBytes() + 1);

			if ($bytes === false)
			{
				throw new \InvalidArgumentException(Text::_('COM_JTFORUM_ATTACHMENT_INVALID'));
			}

			$records[] = self::validateBytes($file['name'], $bytes, self::maxBytes());
		}

		return $records;
	}

	/**
	 * Check image bounds for uploads, GD thumbnails and browser rasterization.
	 *
	 * @param   string  $bytes  Original file.
	 * @param   string  $mime   Expected image type.
	 *
	 * @return  array|null
	 */
	public static function imageSize(string $bytes, string $mime): ?array
	{
		if (!in_array($mime, self::IMAGES, true) || strlen($bytes) > 1048576)
		{
			return null;
		}

		$info = @getimagesizefromstring($bytes);

		if (!$info || ($info['mime'] ?? '') !== $mime || $info[0] < 1 || $info[1] < 1
			|| $info[0] > 4096 || $info[1] > 4096 || $info[0] * $info[1] > self::MAX_PIXELS)
		{
			return null;
		}

		return [$info[0], $info[1]];
	}

	/**
	 * Check RIFF chunk boundaries and reject animation without scanning compressed data.
	 *
	 * @param   string  $bytes  WebP file.
	 *
	 * @return  boolean
	 */
	private static function staticWebp(string $bytes): bool
	{
		$length = strlen($bytes);

		if ($length < 20 || substr($bytes, 0, 4) !== 'RIFF' || substr($bytes, 8, 4) !== 'WEBP'
			|| unpack('V', $bytes, 4)[1] !== $length - 8)
		{
			return false;
		}

		$images = 0;
		$offset = 12;

		while ($offset + 8 <= $length)
		{
			$type = substr($bytes, $offset, 4);
			$size = unpack('V', $bytes, $offset + 4)[1];
			$offset += 8;

			if ($size > $length - $offset || $type === 'ANIM' || $type === 'ANMF')
			{
				return false;
			}

			if ($type === 'VP8X' && ($offset !== 20 || $size !== 10 || (ord($bytes[$offset]) & 2)))
			{
				return false;
			}

			if ($type === 'VP8 ' || $type === 'VP8L')
			{
				$images++;
			}

			$offset += $size + ($size % 2);
		}

		return $offset === $length && $images === 1;
	}

	/**
	 * Reserve memory for GD and verify the decoded dimensions.
	 *
	 * @param   string  $bytes  Image data.
	 * @param   array   $info   Validated width and height.
	 *
	 * @return  \GdImage|null
	 */
	public static function decodeImage(string $bytes, array $info): ?\GdImage
	{
		$limit = ini_parse_quantity(ini_get('memory_limit'));

		if ($limit > 0 && $limit - memory_get_usage(true) < $info[0] * $info[1] * 8 + 8388608)
		{
			return null;
		}

		$image = @imagecreatefromstring($bytes);

		return $image && imagesx($image) === $info[0] && imagesy($image) === $info[1] ? $image : null;
	}

	/**
	 * Validate the filename and content of a new upload.
	 *
	 * @param   string   $name   Client filename.
	 * @param   string   $bytes  Uploaded data.
	 * @param   integer  $limit  Maximum file size in bytes.
	 *
	 * @return  array
	 */
	public static function validateBytes(string $name, string $bytes, int $limit): array
	{
		if (!mb_check_encoding($name, 'UTF-8') || strlen($name) > 180
			|| preg_match('/[\p{C}\/\\\\]/u', $name) !== 0
			|| preg_match('/\.(?:php\d*|phtml|phar|cgi|exe|js|html?|svg)\./i', $name)
			|| trim($name) !== $name || str_starts_with($name, '.'))
		{
			throw new \InvalidArgumentException(Text::_('COM_JTFORUM_ATTACHMENT_INVALID'));
		}

		$ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
		$allowed = self::allowedTypes();

		if (!isset($allowed[$ext]))
		{
			throw new \InvalidArgumentException(Text::_('COM_JTFORUM_ATTACHMENT_TYPE'));
		}

		if ($bytes === '')
		{
			throw new \InvalidArgumentException(Text::_('COM_JTFORUM_ATTACHMENT_EMPTY'));
		}

		if (strlen($bytes) > min(1048576, $limit))
		{
			throw new \InvalidArgumentException(Text::sprintf('COM_JTFORUM_ATTACHMENT_TOO_LARGE', intdiv(min(1048576, $limit), 1024)));
		}

		$mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($bytes);

		if ($allowed[$ext] !== $mime)
		{
			throw new \InvalidArgumentException(Text::_('COM_JTFORUM_ATTACHMENT_INVALID'));
		}

		if (in_array($mime, self::IMAGES, true))
		{
			$info = self::imageSize($bytes, $mime);

			if (!$info)
			{
				throw new \InvalidArgumentException(Text::_('COM_JTFORUM_ATTACHMENT_DIMENSIONS'));
			}

			if ($mime === 'image/webp' && (!self::staticWebp($bytes) || !self::decodeImage($bytes, $info)))
			{
				throw new \InvalidArgumentException(Text::_('COM_JTFORUM_ATTACHMENT_WEBP_INVALID'));
			}
		}

		if ($mime === 'text/plain' && (!mb_check_encoding($bytes, 'UTF-8') || str_contains($bytes, "\0")))
		{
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
