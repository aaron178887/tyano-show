<?php

namespace CMS\FrontModule\Components;

use CMS\Model\LocaleManager;
use CMS\Model\MenuManager;
use Nette\Caching\Cache;
use Nette\Caching\IStorage;

/**
 * Class Menu
 * @package CMS\FrontModule\Components
 */
class Menu extends BaseControl
{

	/**
	 * @var int
	 */
	protected $section;

	/**
	 * @var MenuManager
	 */
	protected $menu;

	/**
	 * @var IStorage
	 */
	protected $storage;

	/**
	 * @var array
	 */
	protected $menuModules;

	/**
	 * @var
	 */
	protected $context;

	/**
	 * @var LocaleManager
	 */
	protected $localeManager;

	/**
	 * Menu constructor.
	 * @param int $section
	 * @param array $menuModules
	 * @param MenuManager $menu
	 * @param IStorage $storage
	 * @param LocaleManager $localeManager
	 */
	public function __construct($section = 0, array $menuModules, MenuManager $menu, IStorage $storage, LocaleManager $localeManager)
	{
		$this->section = $section;
		$this->menuModules = $menuModules;
		$this->storage = $storage;
		$this->menu = $menu;
		$this->localeManager = $localeManager;
	}

	/**
	 * @return mixed|NULL
	 */
	public function getMenuItems()
	{
		$cache = new Cache($this->presenter->context->getByType('Nette\Caching\IStorage'), MenuManager::CACHE_KEY);
		$currentLocale = $this->localeManager->getTranslator()->getLocale();
		$menu = $cache->load(MenuManager::CACHE_KEY . '/' . $this->section . '/' . $currentLocale );
		if ( $menu === null ) {
			$menu = $this->initMenu($this->menu->buildArrayTree($this->section));
			$cache->save(MenuManager::CACHE_KEY . '/' . $this->section . '/' . $currentLocale , $menu, [
				Cache::TAGS => [MenuManager::CACHE_KEY],
			]);
		}

		return $menu;
	}

	/**
	 * @param $menu
	 * @return mixed
	 */
	protected function initMenu($menu)
	{
		foreach ( $menu as $key => $menuItem ) {

			if ( !$menuItem['active'] ) {
				unset($menu[$key]);
				continue;
			}

			$menu[$key]['children'] = $this->initMenu($menuItem['children']);
			$menu[$key]['link'] = "#";

			if ( !empty($menuItem['url']) )
				continue;

			if ( $menuItem['module'] == 'emptyLink' ) {
				$menu[$key]['url'] = '#';
				continue;
			}

			if ( !isset($this->menuModules[$menuItem['module']]) ) {
				unset($menu[$key]);
				continue;
			}

			$menuItemService = $this->presenter->context->getByType($this->menuModules[$menuItem['module']]['class']);
			$menu[$key]['baseLink'] = $menuItemService->getBaseLink();
			$menu[$key]['linkParam'] = $menuItemService->getLinkParam($menuItem['item_id']);
		}

		return $menu;
	}

	/**
	 * @param $menuItem
	 * @return bool
	 */
	public function isActive($menuItem)
	{
		if ( $menuItem['module'] != 'link' && $menuItem['module'] != 'emptyLink' )
			if ( $this->presenter->isLinkCurrent($menuItem['baseLink'], $menuItem['linkParam']) )
				return true;

		return false;
	}

	/**
	 * @param $menuItem
	 * @return int
	 */
	public function haveChildren($menuItem)
	{
		return count($menuItem['children']);
	}

	/**
	 * @param $menuItem
	 * @return string
	 */
	public function getMenuItemLink($menuItem)
	{
		return $menuItem['url'] ? $menuItem['url'] : $this->presenter->link($menuItem['baseLink'], $menuItem['linkParam']);
	}
}
