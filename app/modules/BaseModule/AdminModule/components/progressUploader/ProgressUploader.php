<?php


namespace CMS\AdminModule\Components;


use Nette\Application\UI\Control;

/**
 * Class ProgressUploader
 * @package CMS\AdminModule\Components
 */
class ProgressUploader extends Control
{

	/**
	 * @var \Nette\ComponentModel\IContainer
	 */
	protected $formID;

	/**
	 * @var null
	 */
	protected $input;

	/**
	 * ProgressUploader constructor.
	 * @param \Nette\ComponentModel\IContainer $formID
	 * @param null $input
	 */
	public function __construct($formID, $input)
	{
		$this->formID = $formID;
		$this->input = $input;
	}

	public function renderJS()
	{
		$this->template->setFile(__DIR__ . '/progressUploaderJS.latte');
		$this->template->formID = $this->formID;
		$this->template->inputID = $this->input->getHtmlID();
		$this->template->render();
	}

	public function render()
	{
		$this->template->setFile(__DIR__ . '/progressUploader.latte');
		$this->template->input = $this->input;
		$this->template->render();
	}

}
