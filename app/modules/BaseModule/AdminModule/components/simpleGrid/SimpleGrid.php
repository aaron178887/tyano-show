<?php

namespace CMS\AdminModule\Components;

/**
 * @author     Jakub Holub
 */
class SimpleGrid extends \Nette\Application\UI\Control
{

	/** @var array */
	protected $columns;

	/** @var  array */
	protected $actions;

	/** @var \Nette\Database\Table\Selection */
	protected $selection;

	/** @var  string */
	protected $panelIcon = "";

	/** @var  string */
	protected $panelName = "";

	/** @var string */
	protected $noResultsMessage = 'Nenalezeny žádné záznamy.';

	/**
	 * @param \Nette\Database\Table\Selection $selection
	 */
	public function __construct(\Nette\Database\Table\Selection $selection)
	{
		parent::__construct();
		$this->selection = $selection;
	}

	/**
	 * @param $name
	 * @param $label
	 * @param $renderer
	 */
	public function addColumn($name, $label, $renderer = null)
	{
		$this->columns[$name]['label'] = $label;
		$this->columns[$name]['renderer'] = $renderer;
	}

	/**
	 * @param $name
	 * @param $label
	 * @param $icon
	 * @param $color
	 * @param $link
	 * @param null $render
	 */
	public function addAction($name, $label, $icon, $color, $link, $render = null)
	{
		$this->actions[$name]['label'] = $label;
		$this->actions[$name]['icon'] = $icon;
		$this->actions[$name]['color'] = $color;
		$this->actions[$name]['link'] = $link;
		$this->actions[$name]['render'] = $render;
	}

	/**
	 * @param $icon string
	 */
	public function setPanelIcon($icon)
	{
		$this->panelIcon = $icon;
	}

	/**
	 * @param $name string
	 */
	public function setPanelName($name)
	{
		$this->panelName = $name;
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
		$rows = array();
		foreach ( $this->columns as $name => $column ) {
			foreach ( $this->selection as $id => $row ) {
				if ( !empty($column['renderer']) ) {
					$rows[$id][$name] = call_user_func($column['renderer'], $row);
				} else {
					$rows[$id][$name] = $row[$name];
				}
			}
		}

		$this->template->columns = $this->columns;
		$this->template->actions = $this->actions;
		$this->template->rows = $rows;
		$this->template->panelIcon = $this->panelIcon;
		$this->template->panelName = $this->panelName;
		$this->template->noResultsMessage = $this->noResultsMessage;
		$this->template->setFile(__DIR__ . '/simpleGrid.latte');
		$this->template->render();
	}

}
