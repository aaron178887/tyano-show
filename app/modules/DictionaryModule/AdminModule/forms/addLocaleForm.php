<?php


namespace CMS\AdminModule\Forms;


use Nifty\Form\Form;

/**
 * Class AddLocaleForm
 * @package CMS\AdminModule\Forms
 */
class AddLocaleForm extends Form
{

	/**
	 * AddLocaleForm constructor.
	 */
	public function __construct()
	{
		parent::__construct();

		$this->addText('locale', 'Název jazyka:')
			->addRule(FORM::FILLED, 'Zadejte název jazyka');

		$this->addSubmit('send', 'Uložit');
	}

}
