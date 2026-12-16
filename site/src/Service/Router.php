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
use Joomla\CMS\Categories\CategoryFactoryInterface;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

\defined('_JEXEC') or die;

/**
 * Joomla owns the menu and language prefix. Resolve only the remaining path.
 *
 * @since  1.0.1
 */
final class Router extends RouterView
{
	private const ROUTES = [
		'topic' => ['topicid', ''],
		'category' => ['catid', ''],
		'preview' => ['id', 'attachment.preview'],
		'download' => ['id', 'attachment.download'],
	];

	/** @var array|null  Category ID to path. */
	private ?array $paths = null;

	/** @var array  Path to category ID. */
	private array $categories = [];

	/** @var array  Topic paths for this request. */
	private array $topics = [];

	/** Read each published category once in parent-first order.
	 *
	 * @return  void
	 */
	private function loadPaths(): void
	{
		if ($this->paths !== null)
		{
			return;
		}

		$this->paths = [];
		$query = $this->db->createQuery()->select('id, parent_id AS parent, alias')->from('#__categories')
			->where("extension = 'com_jtforum' AND published = 1")
			->whereIn('access', $this->app->getIdentity()->getAuthorisedViewLevels(), ParameterType::INTEGER)
			->order('lft');

		foreach ($this->db->setQuery($query)->loadObjectList() as $row)
		{
			$parent = (int) $row->parent;

			if ($row->alias === '' || ($parent !== 1 && !isset($this->paths[$parent])))
			{
				continue;
			}

			$path = ($parent === 1 ? '' : $this->paths[$parent] . '/') . $row->alias;
			$this->paths[(int) $row->id] = $path;
			$this->categories[$path] = (int) $row->id;
		}
	}

	/** Resolve a listing's visible topics together, including latest-topic cards.
	 *
	 * @param   array  $ids  Topic IDs.
	 *
	 * @return  void
	 */
	public function prime(array $ids): void
	{
		$ids = array_diff(array_unique(array_map('intval', $ids)), array_keys($this->topics));

		if (!$ids)
		{
			return;
		}

		$this->loadPaths();
		$this->topics += array_fill_keys($ids, null);
		$query = $this->db->createQuery()->select('id, catid, alias')->from('#__jtforum_topics')
			->where('state = 1')->whereIn('id', array_values($ids), ParameterType::INTEGER);

		foreach ($this->db->setQuery($query)->loadObjectList() as $row)
		{
			if ($row->alias && isset($this->paths[$row->catid]))
			{
				$path = $this->paths[$row->catid] . '/' . $row->alias;

				if (!isset($this->categories[$path]))
				{
					$this->topics[$row->id] = $path;
				}
			}
		}
	}

	/**
	 * Build path segments after Joomla's menu rules have run.
	 *
	 * @param   array  $query  Remaining route variables.
	 *
	 * @return  array
	 */
	public function build(&$query)
	{
		$segments = parent::build($query);

		foreach (self::ROUTES as $route => [$key, $task])
		{
			$id = (int) ($query[$key] ?? 0);

			if (($query['task'] ?? '') !== $task || $id <= 0)
			{
				continue;
			}

			$path = null;

			if ($key === 'topicid')
			{
				$this->prime([$id]);
				$path = $this->topics[$id];
			}
			elseif ($key === 'catid')
			{
				$this->loadPaths();
				$path = $this->paths[$id] ?? null;
			}

			unset($query[$key], $query['task']);

			return array_merge($segments, $path === null ? [$route, (string) $id] : explode('/', $path));
		}

		return $segments;
	}

	/**
	 * Leave unknown paths unconsumed so Joomla responds with 404.
	 *
	 * @param   array  $segments  Remaining path segments.
	 *
	 * @return  array
	 */
	public function parse(&$segments)
	{
		$vars = parent::parse($segments);

		if (!$segments)
		{
			return $vars;
		}

		$parts = array_values($segments);
		$route = $parts[0];

		// Preserve original URLs in place, including query parameters and fragments.
		if (count($parts) === 2 && isset(self::ROUTES[$route]) && preg_match('/^[1-9][0-9]{0,9}$/D', $parts[1]))
		{
			[$key, $task] = self::ROUTES[$route];
			$vars[$key] = (int) $parts[1];

			if ($task !== '')
			{
				$vars['task'] = $task;
			}
		}
		else
		{
			$this->loadPaths();
			$path = implode('/', $parts);

			if (isset($this->categories[$path]))
			{
				$vars['catid'] = $this->categories[$path];
			}
			else
			{
				$alias = array_pop($parts);
				$category = $this->categories[implode('/', $parts)] ?? 0;

				if (!$category || !preg_match('/^[a-z0-9-]+$/D', $alias))
				{
					return $vars;
				}

				$query = $this->db->createQuery()->select('id')->from('#__jtforum_topics')
					->where('catid = :category AND alias = :alias AND state = 1')
					->bind(':category', $category, ParameterType::INTEGER)->bind(':alias', $alias);
				$id = (int) $this->db->setQuery($query)->loadResult();

				if (!$id)
				{
					return $vars;
				}

				$vars['topicid'] = $id;
			}
		}

		$segments = [];
		$vars['view'] = 'forum';

		return $vars;
	}

	/**
	 * Joomla's RouterFactory passes its optional category factory third.
	 *
	 * @param   SiteApplication            $app   Site application.
	 * @param   AbstractMenu               $menu  Site menu.
	 * @param   ?CategoryFactoryInterface  $_     Unused factory.
	 * @param   DatabaseInterface          $db    Database driver.
	 */
	public function __construct(SiteApplication $app, AbstractMenu $menu, ?CategoryFactoryInterface $_, private DatabaseInterface $db)
	{
		$this->registerView(new RouterViewConfiguration('forum'));

		parent::__construct($app, $menu);

		$this->attachRule(new MenuRules($this));
		$this->attachRule(new StandardRules($this));
		$this->attachRule(new NomenuRules($this));
	}
}
