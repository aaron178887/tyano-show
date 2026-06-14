<?php


namespace CMS\FrontModule\Components;


/**
 * Class Analytics
 * @package CMS\FrontModule\Components
 */
class Analytics extends BaseControl
{

	/**
	 * @var \Nette\ComponentModel\IContainer
	 */
	protected $trackingID;

	/**
	 * Analytics constructor.
	 * @param \Nette\ComponentModel\IContainer $trackingID
	 */
	public function __construct($trackingID)
	{
		$this->trackingID = $trackingID;

		parent::__construct();
	}

	protected function beforeRender()
	{
		$this->template->trackingID = $this->trackingID;
	}
}
