<?php


namespace CMS\AdminModule\Forms;


use Nifty\Form\Form;

/**
 * Class RoleForm
 * @package CMS\AdminModule\Forms
 */
class RoleForm extends Form
{

	/**
	 * RoleForm constructor.
	 */
	public function __construct()
	{
		parent::__construct();

		$this->addText('name', 'Název:')
			->addRule(FORM::FILLED, 'Zadejte název role');

		$this->addSubmit('send', 'Uložit');
	}
}
 