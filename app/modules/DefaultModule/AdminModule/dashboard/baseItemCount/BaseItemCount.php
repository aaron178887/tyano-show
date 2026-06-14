<?php


namespace CMS\AdminModule\DashboardWidgets;


use Nette\Application\UI\Control;

/**
 * Class BaseItemCount
 * @package CMS\AdminModule\DashboardWidgets
 */
class BaseItemCount extends Control
{

	/**
	 * @var \Nette\ComponentModel\IContainer
	 */
	protected $widgetParams;

	/**
	 * BaseItemCount constructor.
	 * @param \Nette\ComponentModel\IContainer $widgetParams
	 */
	public function __construct($widgetParams)
	{
		$this->widgetParams = $widgetParams;
		parent::__construct();
	}

	public function render()
	{
		$this->template->widgetParams = $this->widgetParams;
		$this->template->setFile(__DIR__ . '/baseItemCount.latte');
		$this->template->render();
	}

}
