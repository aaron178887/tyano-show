<?php


namespace CMS\AdminModule\DashboardWidgets;


use Nette\Application\UI\Control;

/**
 * Class BaseCreateItem
 * @package CMS\AdminModule\DashboardWidgets
 */
class BaseCreateItem extends Control
{

	/**
	 * @var \Nette\ComponentModel\IContainer
	 */
	protected $widgetParams;

	/**
	 * BaseCreateItem constructor.
	 * @param \Nette\ComponentModel\IContainer $widgetParams
	 */
	public function __construct($widgetParams)
	{
		parent::__construct();

		$this->widgetParams = $widgetParams;
	}

	public function render()
	{
		$this->template->link = $this->widgetParams['link'];
		$this->template->icon = $this->widgetParams['icon'];
		$this->template->panel = $this->widgetParams['panel'];
		$this->template->text = $this->widgetParams['text'];

		$this->template->setFile(__DIR__ . '/baseCreateItem.latte');
		$this->template->render();
	}
}
