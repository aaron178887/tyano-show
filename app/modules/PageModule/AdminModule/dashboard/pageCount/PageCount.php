<?php


namespace CMS\AdminModule\DashboardWidgets;


use CMS\Model\PageManager;

/**
 * Class PageCount
 * @package CMS\AdminModule\DashboardWidgets
 */
class PageCount extends BaseItemCount
{

	/**
	 * @var PageManager
	 */
	protected $pages;

	/**
	 * PageCount constructor.
	 * @param \Nette\ComponentModel\IContainer $widgetParams
	 * @param PageManager $pages
	 */
	public function __construct($widgetParams, PageManager $pages)
	{
		$this->pages = $pages;
		parent::__construct($widgetParams);
	}


	public function render()
	{
		$this->template->count = $this->pages->findAll()->count();
		parent::render();
	}

}
