<?php


namespace CMS\AdminModule\Forms;


use Nifty\Form\Form;

/**
 * Class AddPhraseForm
 * @package CMS\AdminModule\Forms
 */
class AddPhraseForm extends Form
{

	/**
	 * AddPhraseForm constructor.
	 */
	public function __construct()
	{
		parent::__construct();

		$this->addText('key', 'Klíčové slovo:')
			->addRule(FORM::FILLED, 'Zadejte klíčové slovo');

		$this->addSubmit('send', 'Uložit');
	}

}
 