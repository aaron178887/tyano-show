<?php


namespace CMS\AdminModule\Components;


use Nette\Application\UI\Control;
use Nette\Utils\Strings;

/**
 * Class AjaxSlugGenerator
 * @package CMS\AdminModule\Components
 */
class AjaxSlugGenerator extends Control
{

	/**
	 * @var string
	 */
	protected $generatorID;

	/**
	 * @var string
	 */
	protected $destinationID;

	/**
	 * AjaxSlugGenerator constructor.
	 * @param string $generatorID
	 * @param string $destinationID
	 */
	public function __construct($generatorID, $destinationID)
	{
		$this->generatorID = $generatorID;
		$this->destinationID = $destinationID;
	}

	/**
	 * @param $value
	 */
	public function handleGenerateSlug($value)
	{
		if ( $this->presenter->isAjax() ) {
			$slug = Strings::webalize($value);
			echo $slug;
			exit();
		}
	}

	public function render()
	{
		$this->template->setFile(__DIR__ . '/ajaxSlugGenerator.latte');
		$this->template->generatorID = $this->generatorID;
		$this->template->destinationID = $this->destinationID;
		$this->template->render();
	}

}
