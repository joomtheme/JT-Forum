<?php

use Joomla\CMS\Factory;
use Joomla\CMS\User\UserFactoryInterface;
use Joomla\CMS\Event\Privacy\ExportRequestEvent;
use Joomla\CMS\Event\Privacy\RemoveDataEvent;
use Joomla\Component\Privacy\Administrator\Table\RequestTable;

require __DIR__ . '/bootstrap.php';

$app = Factory::getApplication();
$app->createExtensionNamespaceMap();
if (!str_starts_with($app->get('db'), 'jtqa') || $app->get('mailer') !== 'smtp'
    || $app->get('smtphost') !== '127.0.0.1' || (int) $app->get('smtpport') !== 1026) {
    throw new RuntimeException('Requires disposable jtqa site and local SMTP capture');
}
putenv('JTFORUM_DOCUMENT_ROOT=' . JPATH_BASE);
[$script, $root, $id, $method] = $argv;
$user = $c->get(UserFactoryInterface::class)->loadUserById((int) $id);
$app->loadIdentity($user);
$app->getLanguage()->load("com_jtforum", JPATH_ADMINISTRATOR);
$factory = $app->bootComponent('com_jtforum')->getMVCFactory();
$moderate = $method === 'moderate';
$model = $factory->createModel($moderate ? 'Moderation' : 'Forum', $moderate ? 'Administrator' : 'Site', ['ignore_request' => true]);
$model->setCurrentUser($user);
$args = json_decode($argv[4] ?? '[]', true, 512, JSON_THROW_ON_ERROR);
$start = hrtime(true);
$count = $db->getCount();
try {
    if ($method === 'revision') {
        [$topic, $reply] = $args;
        $message = $reply
            ? $db->setQuery('SELECT id, body, body_format FROM #__jtforum_posts WHERE id = ' . (int) $reply)->loadAssoc()
            : $model->getTopic($topic, $model->getCategories());
        $result = $model->editRevision($message);
    } elseif ($method === 'deleted') {
        $event = new Joomla\CMS\Event\User\AfterDeleteEvent('onUserAfterDelete', [
            'subject' => ['id' => (int) $id], 'deletingResult' => true,
        ]);
        $app->bootPlugin('jtforum', 'user')->deleted($event);
        $result = true;
    } elseif (in_array($method, ['export', 'remove'], true)) {
        $plugin = $app->bootPlugin('jtforum', 'privacy');
        $args = ['subject' => new RequestTable($db), 'user' => $user];
        if ($method === 'export') {
            $event = new ExportRequestEvent('onPrivacyExportRequest', $args);
            $plugin->exportForum($event);
            $result = count($event->getArgument('result')[0]);
        } else {
            $plugin->removeForum(new RemoveDataEvent('onPrivacyRemoveData', $args));
            $result = true;
        }
    } elseif (in_array($method, ['createTopic', 'createReply', 'editMessage', 'moderate', 'setReaction',
        'setSubscription', 'setMailPreference', 'deliverNotifications', 'reportMessage', 'canPost'], true)) {
        $result = $model->$method(...$args);
    } else {
        throw new InvalidArgumentException('Unknown action');
    }
    echo json_encode([$result, (hrtime(true) - $start) / 1e6, $db->getCount() - $count, memory_get_peak_usage()]), PHP_EOL;
} catch (InvalidArgumentException $error) {
    if ($method !== 'editMessage' || $error->getMessage() !== Joomla\CMS\Language\Text::_('COM_JTFORUM_EDIT_CONFLICT')) {
        throw $error;
    }
    echo json_encode(['conflict']), PHP_EOL;
} catch (RuntimeException $error) {
    if (in_array($error->getCode(), [403, 404], true)) {
        echo json_encode(['denied', $error->getCode()]), PHP_EOL;
    } else {
        throw $error;
    }
}
