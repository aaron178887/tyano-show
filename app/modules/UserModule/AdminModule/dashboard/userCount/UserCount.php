<?php


namespace CMS\AdminModule\DashboardWidgets;


use CMS\Model\UserManager;

/**
 * Class UserCount
 * @package CMS\AdminModule\DashboardWidgets
 */
class UserCount extends BaseItemCount
{

	/**
	 * @var UserManager
	 */
	protected $users;

	/**
	 * UserCount constructor.
	 * @param \Nette\ComponentModel\IContainer $widgetParams
	 * @param UserManager $users
	 */
	public function __construct($widgetParams, UserManager $users)
	{
		$this->users = $users;
		parent::__construct($widgetParams);
	}


	public function render()
	{
		$this->template->count = $this->users->findAll()->count();
		parent::render();
	}

}
