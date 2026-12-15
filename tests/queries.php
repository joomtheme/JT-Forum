<?php

// Read-only checks on the single topic and reply seeded by the direct upgrade tests.
use Joomla\CMS\User\User;
use JoomlaTR\Component\JtForum\Site\Model\ForumModel;

require __DIR__ . '/bootstrap.php';

$model = new ForumModel(['ignore_request' => true]);
$model->setDatabase($db);
$model->setCurrentUser(new User());
$topic = $db->setQuery('SELECT id, catid FROM #__jtforum_topics')->loadAssoc();
$id = (int) $topic['id'];
$category = (int) $topic['catid'];
$categories = [$category => ['id' => $category]];

foreach ([false, true] as $directory) {
    $stats = $model->getCategoryStats($categories, $directory)[$category];
    if ((int) $stats['topics'] !== 1 || (int) $stats['replies'] !== 1) {
        throw new RuntimeException('Unexpected category counts');
    }
}

if (count($model->getReplies($id, $categories, 0)) !== 1 || $model->getReplies($id, $categories, 1) !== []) {
    throw new RuntimeException('Unexpected page boundary');
}

echo "Category counts and pagination passed\n";
