<?php

require __DIR__ . '/bootstrap.php';

$app = Joomla\CMS\Factory::getApplication();
if (!str_starts_with($app->get('db'), 'jtbench') || $app->get('mailer') !== 'smtp'
    || $app->get('smtphost') !== '127.0.0.1' || (int) $app->get('smtpport') !== 1026) {
    throw new RuntimeException('Requires disposable jtbench site and local SMTP capture');
}
$app->createExtensionNamespaceMap();
$app->getLanguage()->load('com_jtforum', JPATH_ADMINISTRATOR);
$model = $app->bootComponent('com_jtforum')->getMVCFactory()->createModel('Forum', 'Site', ['ignore_request' => true]);
$count = $db->getCount();
$start = hrtime(true);
$model->deliverNotifications();
printf("%.2f ms, %d queries, %d peak bytes\n", (hrtime(true) - $start) / 1e6, $db->getCount() - $count, memory_get_peak_usage());
