<?php

require __DIR__ . '/bootstrap.php';

$model = new JoomlaTR\Component\JtForum\Site\Model\ForumModel(['ignore_request' => true]);
$model->setDatabase($db);
$model->setCurrentUser(new Joomla\CMS\User\User());
$categories = $model->getCategories();
if (count($categories) !== 10) {
    throw new RuntimeException('Use the scale.sql fixture');
}
foreach (['home', 'categories', 'latest', 'category', 'solved', 'popular', 'first', 'last'] as $case) {
    $model->setState('forum.filter', $case);
    for ($i = 0; $i <= (int) ($argv[2] ?? 5); $i++) {
        $monitor = new Joomla\Database\Monitor\DebugMonitor();
        $db->setMonitor($monitor);
        memory_reset_peak_usage();
        $start = hrtime(true);
        if ($case === 'home' || $case === 'categories') {
            $model->getCategoryStats($categories, $case === 'categories');
        }
        if ($case === 'first' || $case === 'last') {
            $topic = $model->getDiscussion(1, $categories);
            $rows = $model->getReplies(1, $categories, $case === 'first' ? 0 : $topic['total'] - 51);
        } elseif ($case !== 'categories') {
            $rows = $model->getTopics($categories, $case === 'category' ? $categories[91] : null, 0);
        }
        $elapsed = (hrtime(true) - $start) / 1e6;
        $times = $monitor->getTimings();
        $sql = 0;
        foreach (array_chunk($times, 2) as [$begin, $end]) {
            $sql += 1000 * ($end - $begin);
        }
        if ($i) {
            printf("%s,%d,%.3f,%.3f,%d\n", $case, count($times) / 2, $sql, $elapsed, memory_get_peak_usage());
        }
    }
}
