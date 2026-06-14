<?php


namespace CMS\AdminModule\Forms;


use Nifty\Form\Form;

/**
 * Class ImportForm
 * @package CMS\AdminModule\Forms
 */
class ImportForm extends Form
{

	/**
	 * ImportForm constructor.
	 */
	public function __construct()
	{
		parent::__construct();

		$this->addUpload('file', 'Soubor:')
			->addRule(FORM::FILLED, 'Vyberte soubor k nahrání.');

		$this->addHidden('locale');

		$this->addSubmit('send', 'Uložit');
	}

}
 