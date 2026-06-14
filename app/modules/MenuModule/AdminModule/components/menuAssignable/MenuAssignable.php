<?php


namespace CMS\AdminModule;


use Nette\Application\UI\Control;
use Nifty\Form\Form;

/**
 * Class MenuAssignable
 * @package CMS\AdminModule
 */
class MenuAssignable extends Control
{

	/**
	 * @var array
	 */
	protected $items;

	/**
	 * @var mixed
	 */
	protected $selected;

	/**
	 * @var mixed
	 */
	protected $selectedItem;

	/**
	 * @var bool
	 */
	public $renderLinks = true;

	/**
	 * MenuAssignable constructor.
	 * @param array $items
	 */
	public function __construct(array $items)
	{
		uasort($items, function ($a, $b) {
			return $a['order'] - $b['order'];
		});

		$this->items = $items;

		$keys = array_keys($this->items);
		$this->selected = reset($keys);
	}

	/**
	 * @param $selected
	 */
	public function setSelected($selected)
	{
		$this->selected = $selected;
	}

	/**
	 * @param $selectedItem
	 */
	public function setSelectedItem($selectedItem)
	{
		$this->selectedItem = $selectedItem;
	}

	/**
	 * @param $module
	 */
	public function handleChange($module)
	{
		$keys = array_keys($this->items);

		if ( !in_array($module, $keys) )
			$module = reset($keys);

		$this->selected = $module;
		$this->redrawControl('link');
	}

	/**
	 * @param $namespace
	 * @return mixed
	 */
	protected function getValuesFor($namespace)
	{
		return $this->presenter->context->getByType($namespace)->getValues();
	}

	/**
	 * @param $namespace
	 * @param $item
	 * @return mixed
	 */
	protected function checkExistenceFor($namespace, $item)
	{
		return $this->presenter->context->getByType($namespace)->checkItemExistence($item);
	}

	public function render()
	{
		$this->template->items = $this->items;

		if ( !isset($this->items[$this->selected]) ) {
			$keys = array_keys($this->items);
			$this->selected = $keys[0];
		}

		$this->template->selected = $this->selected;
		$this->presenter['menuForm']['module']->setValue($this->selected);

		if ( $this->items[$this->selected]['isSelect'] ) {
			$values = $this->getValuesFor($this->items[$this->selected]['class']);

			$this->presenter['menuForm']['item_id']->caption = $this->items[$this->selected]['label'];
			$this->presenter['menuForm']['item_id']->setItems($values);
			$this->presenter['menuForm']['item_id']->addRule(Form::FILLED, 'Vyberte položku.');

			if ( $this->checkExistenceFor($this->items[$this->selected]['class'], $this->selectedItem) )
				$this->presenter['menuForm']['item_id']->setValue($this->selectedItem);
		}
		else {
			if($this->selected != 'emptyLink')
				$this->presenter['menuForm']['url']->addRule(FORM::FILLED, 'Zadejte odkaz.');
		}

		$this->template->setFile(__DIR__ . '/menuAssignable.latte');
		$this->template->render();
	}
}
