<?php

/**
 * @package     JTForum
 * @copyright   (C) 2026 Joomla! Türkiye
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

namespace JoomlaTR\Component\JtForum\Site\Controller;

use Joomla\CMS\Language\Multilanguage;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use JoomlaTR\Component\JtForum\Administrator\Helper\AttachmentPolicy;
use JoomlaTR\Component\JtForum\Administrator\Helper\AttachmentPreview;

\defined('_JEXEC') or die;

final class AttachmentController extends BaseController
{
    public function download(): void
    {
        $this->serve(false);
    }

    public function preview(): void
    {
        $this->serve(true);
    }

    private function serve(bool $preview): void
    {
        if ($this->app->getInput()->getMethod() !== 'GET') {
            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 405);
        }
        /** @var \JoomlaTR\Component\JtForum\Site\Model\ForumModel $model */
        $model = $this->getModel('Forum', 'Site', ['ignore_request' => true]);
        $model->setState('forum.language', Multilanguage::isEnabled() ? $this->app->getLanguage()->getTag() : null);
        $file = $model->getDownload($this->app->getInput()->getInt('id', 0));
        $name = rawurlencode($file['name']);
        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $fallback = 'attachment' . (isset(AttachmentPolicy::TYPES[$extension]) ? '.' . $extension : '');
        $bytes = $preview ? AttachmentPreview::thumbnail($file['bytes'], $file['mime']) : $file['bytes'];

        /** @var \Joomla\CMS\Application\SiteApplication $app */
        $app = $this->app;
        // The browser can draw validated images to a canvas. Keep the original download-only.
        if (!$preview && $app->getInput()->getBool('raster')) {
            if (!AttachmentPolicy::imageSize($bytes, $file['mime'])) {
                throw new \RuntimeException(Text::_('COM_JTFORUM_ATTACHMENT_NOT_FOUND'), 404);
            }
            $app->setHeader('X-JTForum-Image', $file['mime'], true);
        }
        // End any buffered page output before committing this terminal binary response.
        // A plugin's BOM or debug text would otherwise be prepended to the verified file.
        while ($buffer = ob_get_status()) {
            if (!($buffer['flags'] & PHP_OUTPUT_HANDLER_REMOVABLE)) {
                if (ob_get_length() && (!($buffer['flags'] & PHP_OUTPUT_HANDLER_CLEANABLE) || !ob_clean())) {
                    throw new \RuntimeException(Text::_('COM_JTFORUM_BINARY_RESPONSE_ERROR'), 500);
                }
                break;
            }
            if (!ob_end_clean()) {
                throw new \RuntimeException(Text::_('COM_JTFORUM_BINARY_RESPONSE_ERROR'), 500);
            }
        }
        if (headers_sent()) {
            throw new \RuntimeException(Text::_('COM_JTFORUM_BINARY_RESPONSE_ERROR'), 500);
        }
        if (!ob_get_level() && !ini_get('zlib.output_compression')) {
            $app->setHeader('Content-Length', (string) strlen($bytes), true);
        }
        $app->setHeader('Content-Type', $preview ? 'image/jpeg' : 'application/octet-stream', true);
        $app->setHeader('Content-Disposition', $preview ? 'inline; filename="preview.jpg"' : 'attachment; filename="' . $fallback . '"; filename*=UTF-8\'\'' . $name, true);
        $app->setHeader('X-Content-Type-Options', 'nosniff', true);
        $app->setHeader('Cache-Control', 'private, no-store, no-transform, max-age=0', true);
        $app->setHeader('Content-Security-Policy', "default-src 'none'; sandbox", true);
        $app->setHeader('Cross-Origin-Resource-Policy', 'same-origin', true);
        $app->sendHeaders();
        echo $bytes;
        $this->app->close();
    }
}
