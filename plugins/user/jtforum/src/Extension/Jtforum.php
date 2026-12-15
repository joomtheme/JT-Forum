<?php

/**
 * @package     JTForum
 * @copyright   (C) 2026 Joomla! Türkiye
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

namespace JoomlaTR\Plugin\User\Jtforum\Extension;

use Joomla\CMS\Event\User\AfterDeleteEvent;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\Database\DatabaseAwareInterface;
use Joomla\Database\DatabaseAwareTrait;
use Joomla\Event\SubscriberInterface;
use JoomlaTR\Component\JtForum\Administrator\Helper\Erasure;

\defined('_JEXEC') or die;

final class Jtforum extends CMSPlugin implements SubscriberInterface, DatabaseAwareInterface
{
    use DatabaseAwareTrait;

    public static function getSubscribedEvents(): array
    {
        return ['onUserAfterDelete' => 'deleted'];
    }

    public function deleted(AfterDeleteEvent $event): void
    {
        if ($event->getDeletingResult()) {
            Erasure::remove($this->getDatabase(), (int) ($event->getUser()['id'] ?? 0));
        }
    }
}
