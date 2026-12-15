<?php
define('_JEXEC', 1);
define('JPATH_BASE',$argv[1]);
require JPATH_BASE.'/includes/defines.php';
require JPATH_BASE.'/includes/framework.php';
$c=Joomla\CMS\Factory::getContainer();
$c->alias('session','session.cli')->alias(Joomla\Session\SessionInterface::class,'session.cli');
Joomla\CMS\Factory::$application=$c->get(Joomla\Console\Application::class);
require JPATH_BASE.'/components/com_jtforum/src/Model/ForumModel.php';
$db=$c->get(Joomla\Database\DatabaseInterface::class);
