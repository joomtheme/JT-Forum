<?php

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use JoomlaTR\Component\JtForum\Administrator\Helper\AttachmentPolicy;
use JoomlaTR\Component\JtForum\Administrator\Helper\AttachmentPreview;

require __DIR__ . '/bootstrap.php';
Factory::getApplication()->createExtensionNamespaceMap();

function requireAttachment(bool $condition, string $case): void
{
    if (!$condition) {
        throw new RuntimeException($case);
    }
}

function rejectFile(string $name, string $bytes, int $limit = 1048576): void
{
    try {
        AttachmentPolicy::validateBytes($name, $bytes, $limit);
    } catch (InvalidArgumentException $error) {
        requireAttachment($error->getMessage() !== '', 'Expected a user message');
        return;
    }
    throw new RuntimeException('Unexpectedly accepted ' . $name);
}

function webpFixture(int $width, int $quality): string
{
    $image = imagecreatetruecolor($width, 8);
    ob_start();
    imagewebp($image, null, $quality);
    return ob_get_clean();
}

$params = ComponentHelper::getParams('com_jtforum');
$types = AttachmentPolicy::allowedTypes();
requireAttachment(isset($types['jpg'], $types['jpeg'], $types['png'], $types['pdf'], $types['txt']), 'Default formats');
if (($argv[2] ?? '') === '--no-decoder') {
    requireAttachment(!isset($types['webp']), 'Missing decoder must hide WebP');
    rejectFile('duyurular.webp', webpFixture(12, 80));
    echo "WebP disabled without a decoder\n";
    exit;
}
requireAttachment(isset($types['webp']), 'WebP test requires GD with WebP support');
$webp = webpFixture(12, 80);
foreach ([$webp, webpFixture(12, IMG_WEBP_LOSSLESS)] as $bytes) {
    $record = AttachmentPolicy::validateBytes('Duyurular.WEBP', $bytes, 1048576);
    requireAttachment($record['mime'] === 'image/webp' && $record['bytes'] === $bytes, 'Original WebP');
    $thumb = AttachmentPreview::thumbnail($bytes, $record['mime']);
    requireAttachment(getimagesizefromstring($thumb)['mime'] === 'image/jpeg', 'JPEG thumbnail');
}

// Build a two-frame animation using two copies of the generated VP8 image.
$header = "VP8X" . pack('V', 10) . chr(2) . pack('C*', 0, 0, 0, 11, 0, 0, 7, 0, 0);
$frame = pack('C*', 0, 0, 0, 0, 0, 0, 11, 0, 0, 7, 0, 0, 100, 0, 0, 0) . substr($webp, 12);
$frame = 'ANMF' . pack('V', strlen($frame)) . $frame;
$body = 'WEBP' . $header . 'ANIM' . pack('V', 6) . str_repeat(chr(0), 6) . $frame . $frame;
rejectFile('animated.webp', 'RIFF' . pack('V', strlen($body)) . $body);
rejectFile('truncated.webp', substr($webp, 0, -3));
rejectFile('wide.webp', webpFixture(4097, 80));
rejectFile('wrong.png', $webp);
rejectFile('wrong.webp', 'Plain text');
rejectFile('empty.webp', '');
rejectFile('large.webp', $webp, strlen($webp) - 1);
rejectFile('unsupported.gif', 'GIF89a');
$params->set('attachment_webp', 0);
rejectFile('disabled.webp', $webp);
requireAttachment(AttachmentPreview::supports('image/webp'), 'Old attachments remain viewable');
$params->set('attachment_jpeg', 0);
requireAttachment(array_keys(AttachmentPolicy::allowedTypes()) === ['png', 'pdf', 'txt'], 'Both JPEG extensions disabled');
foreach (['png', 'pdf', 'txt'] as $format) {
    $params->set('attachment_' . $format, 0);
}
requireAttachment(AttachmentPolicy::allowedTypes() === [], 'All formats disabled');
echo "Attachment formats, dimensions, animation, integrity, settings and preview checks passed\n";
