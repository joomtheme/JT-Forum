<?php

use Joomla\CMS\User\User;
use JoomlaTR\Component\JtForum\Administrator\Helper\MessageHtml;
use JoomlaTR\Component\JtForum\Site\Model\ForumModel;

define('_JEXEC', 1);
define('JPATH_BASE', realpath($argv[1]));
require JPATH_BASE . '/includes/defines.php';
require JPATH_BASE . '/libraries/bootstrap.php';
require __DIR__ . '/../admin/src/Helper/SupportFields.php';
require __DIR__ . '/../admin/src/Helper/MessageHtml.php';
require __DIR__ . '/../site/src/Model/ForumModel.php';

function check(bool $condition, string $case): void
{
    if (!$condition) {
        throw new RuntimeException($case);
    }
}

$user = new class extends User {
    public function authorise($action, $assetname = null)
    {
        return $assetname === 'com_jtforum.category.2' && $action === 'core.edit.own';
    }
};
$model = (new ReflectionClass(ForumModel::class))->newInstanceWithoutConstructor();
$model->setCurrentUser($user);
$user->id = 7;
$user->guest = 1;
$topic = ['catid' => 2, 'locked' => 0];
$own = ['user_id' => 7];
check(!$model->canEdit($topic, $own), 'Guest');
$user->guest = 0;
$user->block = 1;
check(!$model->canEdit($topic, $own), 'Blocked account');
$user->block = 0;
check($model->canEdit($topic, $own), 'Own message');
check(!$model->canEdit($topic, ['user_id' => 8]), 'Other author');
check(!$model->canEdit($topic, ['user_id' => 0]), 'Erased author');
check(!$model->canPost(3, 'core.edit.own'), 'Wrong category');
$topic['locked'] = 1;
check(!$model->canEdit($topic, $own), 'Locked topic');
$rows = [
    ['id' => 2, 'parent_id' => 1, 'title' => 'Public'],
    ['id' => 4, 'parent_id' => 3, 'title' => 'Missing ancestor'],
    ['id' => 5, 'parent_id' => 4, 'title' => 'Descendant'],
    ['id' => 6, 'parent_id' => 2, 'title' => 'Visible'],
];
check(array_keys(ForumModel::visibleTree($rows)) === [2, 6], 'Ancestor visibility');
echo "Permission fixtures passed\n";

foreach (['/kullanim-kosullari', '/gizlilik-politikasi', '/üye?q=a&amp;b=c#x', 'https://example.org/yardım', 'http://example.org/'] as $href) {
    $link = '<a href="' . $href . '"><b>Üye</b></a>';
    $input = '<a style="color:red" target="_self" onclick="unused()" href="' . $href . '"><b>Üye</b></a>';
    check(MessageHtml::sanitize($input) === $link, 'Only the link destination survives');
    check(MessageHtml::render($link, 1) === $link, 'Re-filtering a link');
}
foreach (['', 'other', 'javascript:void(0)', 'data:text/plain,hello', 'ftp://example.org', '//example.org',
          '/\\example.org', '/invalid path', '/bad%xy', 'https://', 'https://user@example.org', 'https://bad host',
          'http://example.org:99999', 'java&#x09;script:void(0)', '&#47;&#47;example.org'] as $href) {
    check(MessageHtml::sanitize('<a href="' . $href . '">label</a>') === 'label', 'Invalid destination ' . $href);
}
check(MessageHtml::render('<b>old</b>', 0) === '&lt;b&gt;old&lt;/b&gt;', 'Legacy plain text');
check(MessageHtml::sanitize('<p style="color:red">ok</p><script>unused()</script><iframe></iframe><img src="/x">') === '<p>ok</p>', 'Restricted content');
$blank = '<a href="/yardim" target="_blank" rel="noopener noreferrer">Help</a>';
check(MessageHtml::sanitize('<a href="/yardim" target="_BLANK" rel="opener" onclick="unused()">Help</a>') === $blank, 'Safe new tab');
check(MessageHtml::render($blank, 1) === $blank, 'New tab survives reload');
check(MessageHtml::sanitize('<a href="/yardim" target="frame">Help</a>') === '<a href="/yardim">Help</a>', 'Ignore named frames');
check(MessageHtml::sanitize('<a href="mailto:test@example.org" target="_blank">Help</a>') === 'Help', 'No target for invalid links');
echo "Message filtering passed\n";
