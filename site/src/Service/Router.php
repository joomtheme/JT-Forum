<?php

/**
 * @package     JTForum
 * @copyright   (C) 2026 Joomla! Türkiye
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

namespace JoomlaTR\Component\JtForum\Site\Service;

use Joomla\CMS\Application\SiteApplication;
use Joomla\CMS\Component\Router\RouterView;
use Joomla\CMS\Component\Router\RouterViewConfiguration;
use Joomla\CMS\Component\Router\Rules\MenuRules;
use Joomla\CMS\Component\Router\Rules\NomenuRules;
use Joomla\CMS\Component\Router\Rules\StandardRules;
use Joomla\CMS\Menu\AbstractMenu;

\defined('_JEXEC') or die;

/**
 * Menu-aware routing for the initial forum view.
 */
final class Router extends RouterView
{
    private const ROUTES = [
        'topic' => ['topicid', ''],
        'category' => ['catid', ''],
        'preview' => ['id', 'attachment.preview'],
        'download' => ['id', 'attachment.download'],
    ];

    public function build(&$query)
    {
        $segments = parent::build($query);
        foreach (self::ROUTES as $route => [$key, $task]) {
            if (($query['task'] ?? '') === $task && isset($query[$key]) && (int) $query[$key] > 0) {
                $segments[] = $route;
                $segments[] = (string) (int) $query[$key];
                unset($query[$key], $query['task']);
                break;
            }
        }

        return $segments;
    }

    public function parse(&$segments)
    {
        $route = $segments[count($segments) - 2] ?? '';
        $id = end($segments);
        if (!isset(self::ROUTES[$route]) || !preg_match('/^[1-9][0-9]{0,9}$/D', (string) $id)) {
            return parent::parse($segments);
        }
        array_splice($segments, -2);
        $vars = parent::parse($segments);
        [$key, $task] = self::ROUTES[$route];
        $vars['view'] = 'forum';
        $vars[$key] = (int) $id;
        if ($task !== '') {
            $vars['task'] = $task;
        }

        return $vars;
    }

    public function __construct(SiteApplication $app, AbstractMenu $menu)
    {
        $this->registerView(new RouterViewConfiguration('forum'));

        parent::__construct($app, $menu);

        $this->attachRule(new MenuRules($this));
        $this->attachRule(new StandardRules($this));
        $this->attachRule(new NomenuRules($this));
    }
}
