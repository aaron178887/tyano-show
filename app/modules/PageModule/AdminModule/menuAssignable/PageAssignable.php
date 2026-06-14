<?php


namespace CMS\AdminModule\MenuAssignable;


use CMS\AdminModule\IMenuAssignable;
use CMS\Model\LocaleManager;
use CMS\Model\PageManager;

/**
 * Class PageAssignable
 * @package CMS\AdminModule\MenuAssignable
 */
class PageAssignable implements IMenuAssignable
{

	/**
	 * @var string
	 */
	private $baseLink = 'Page:default';

	/**
	 * @var PageManager
	 */
	protected $pages;

	/**
	 * @var LocaleManager
	 */
	protected $localeManager;

	/**
	 * PageAssignable constructor.
	 * @param PageManager $pages
	 * @param LocaleManager $localeManager
	 */
	public function __construct(PageManager $pages, LocaleManager $localeManager)
	{
		$this->pages = $pages;
		$this->localeManager = $localeManager;
	}

	/**
	 * @param $id
	 * @return int
	 */
	public function checkItemExistence($id)
	{
		return $this->pages->findAll()->where('id', $id)->count();
	}

	/**
	 * @return array
	 */
	public function getValues()
	{
		return $this->pages->findAll()->order('id DESC')->fetchPairs('id', 'name');
	}

	/**
	 * @return string
	 */
	public function getBaseLink()
	{
		return $this->baseLink;
	}

	/**
	 * @param $id
	 * @return null
	 */
	public function getLinkParam($id)
	{
		$column = $this->localeManager->getColumnName('slug');
		$page = $this->pages->findAll()->select('slug, ' . $column)->where('id = ?', $id)->fetch();

		if ( !$page )
			return null;

		if ( !$page->$column )
			return $page->slug;

		return $page->$column;
	}

}
