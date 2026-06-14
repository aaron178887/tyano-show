<?php

namespace CMS\AdminModule\DashboardWidgets;


use Nette\Application\UI\Control;

/**
 * Class BaseItemList
 * @package CMS\AdminModule\DashboardWidgets
 */
class BaseItemList extends Control
{

	/**
	 * @var \Nette\Database\Table\Selection
	 */
	protected $selection;

	/**
	 * @var array
	 */
	protected $columns = [];

	/**
	 * @var string
	 */
	protected $noResultsMessage = 'Nenalezeny žádné záznamy.';

	/**
	 * @var \Nette\ComponentModel\IContainer
	 */
	protected $widgetParams;

	/**
	 * BaseItemList constructor.
	 * @param \Nette\ComponentModel\IContainer $widgetParams
	 * @param \Nette\Database\Table\Selection $selection
	 */
	public function __construct($widgetParams, \Nette\Database\Table\Selection $selection)
	{
		parent::__construct();
		$this->selection = $selection;
		$this->widgetParams = $widgetParams;
	}

	/**
	 * @param $name
	 * @param $label
	 * @param null $renderer
	 */
	public function addColumn($name, $label, $renderer = null)
	{
		$this->columns[$name]['label'] = $label;
		$this->columns[$name]['renderer'] = $renderer;
	}

	/**
	 * @param $message
	 */
	public function setNoResultsMessage($message)
	{
		$this->noResultsMessage = $message;
	}

	public function render()
	{
		$rows = [];
		foreach ( $this->columns as $name => $column )
			foreach ( $this->selection as $id => $row )
				if ( !empty($column['renderer']) )
					$rows[$id][$name] = call_user_func($column['renderer'], $row);
				else
					$rows[$id][$name] = $row[$name];

		$this->template->columns = $this->columns;
		$this->template->rows = $rows;
		$this->template->noResultsMessage = $this->noResultsMessage;
		$this->template->widgetParams = $this->widgetParams;
		$this->template->setFile(__DIR__ . '/baseItemList.latte');
		$this->template->render();
	}

}
