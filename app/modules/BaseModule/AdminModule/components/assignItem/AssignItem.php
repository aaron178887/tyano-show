<?php


namespace CMS\AdminModule\Components;


use Nette\Application\UI\Control;

/**
 * Class AssignItem
 * @package CMS\AdminModule\Components
 */
class AssignItem extends Control
{

	/** @var string @persistent */
	public $selected;

	/**
	 * @var array|\Nette\ComponentModel\IContainer
	 */
	protected $items;

	/**
	 * @var string
	 */
	protected $editorID;

	/**
	 * AssignItem constructor.
	 * @param \Nette\ComponentModel\IContainer $items
	 * @param null $editorID
	 */
	public function __construct($items, $editorID)
	{
		parent::__construct();

		if ( !$items )
			$items = [];

		uasort($items, function ($a, $b) {
			return $a['order'] - $b['order'];
		});

		$this->items = $items;
		$this->editorID = $editorID;
	}

	/**
	 * @param $presenter
	 * @throws \Exception
	 */
	protected function attached($presenter)
	{
		parent::attached($presenter);

		if ( $this->selected )
			if ( isset($this->items[$this->selected]) ) {
				$component = $this->presenter->context->getByType($this->items[$this->selected]['class'])->create();
				$this->addComponent($component, 'selected');
			}

		$this->redrawControl();
	}

	public function renderJS()
	{
		$this->template->editorID = $this->editorID;
		$this->template->setFile(__DIR__ . '/assignItemJS.latte');
		$this->template->render();
	}

	public function render()
	{
		$this->template->items = $this->items;
		$this->template->setFile(__DIR__ . '/assignItem.latte');
		$this->template->render();

		if($this->presenter->isAjax())
			$this->renderJS();
	}

}
