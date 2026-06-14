<?php


namespace CMS\AdminModule\Forms;


use Nifty\Form\Form;

/**
 * Class WatermarkForm
 * @package CMS\AdminModule\Forms
 */
class WatermarkForm extends Form
{

	/**
	 * WatermarkForm constructor.
	 */
	public function __construct()
	{
		parent::__construct();

		$this->addUpload('watermark', 'Vyberte vodoznak:')
			->addRule(Form::FILLED, 'Vyberte vodoznak.')
			->addRule(Form::IMAGE, 'Vodoznak musí být validní obrázek typu jpg, png nebo gif.');

		$this->addSubmit('send', 'Uložit');
	}

}
 