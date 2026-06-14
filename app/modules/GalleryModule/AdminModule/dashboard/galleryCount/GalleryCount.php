<?php


namespace CMS\AdminModule\DashboardWidgets;


use CMS\Model\GalleryManager;

/**
 * Class GalleryCount
 * @package CMS\AdminModule\DashboardWidgets
 */
class GalleryCount extends BaseItemCount
{

	/**
	 * @var GalleryManager
	 */
	protected $galleries;

	/**
	 * GalleryCount constructor.
	 * @param \Nette\ComponentModel\IContainer $widgetParams
	 * @param GalleryManager $galleries
	 */
	public function __construct($widgetParams, GalleryManager $galleries)
	{
		$this->galleries = $galleries;
		parent::__construct($widgetParams);
	}


	public function render()
	{
		$this->template->count = $this->galleries->findAll()->count();
		parent::render();
	}

}
