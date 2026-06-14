<?php


namespace CMS\AdminModule\DashboardWidgets;


use CMS\Model\NewsManager;

/**
 * Class NewsCount
 * @package CMS\AdminModule\DashboardWidgets
 */
class NewsCount extends BaseItemCount
{

	/**
	 * @var NewsManager
	 */
	protected $news;

	/**
	 * NewsCount constructor.
	 * @param \Nette\ComponentModel\IContainer $widgetParams
	 * @param NewsManager $news
	 */
	public function __construct($widgetParams, NewsManager $news)
	{
		$this->news = $news;
		parent::__construct($widgetParams);
	}


	public function render()
	{
		$this->template->count = $this->news->findAll()->count();
		parent::render();
	}

}
