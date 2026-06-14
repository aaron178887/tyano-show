<?php


namespace CMS\AdminModule\Forms;


use CMS\Model\LocaleManager;
use Nette\Forms\IControl;
use Nifty\Form\TranslatedForm as Form;
use CMS\Model\OrderManager;

/**
 * Class OrderForm
 * @package CMS\AdminModule\Forms
 */
class OrderForm extends Form
{

	/**
	 * OrderForm constructor.
	 * @param LocaleManager $locales
	 */
	public function __construct(LocaleManager $locales)
	{
		parent::__construct($locales);

		$this->addText('submitted', 'Datum a čas objednávky:')
			->setRequired(true)
			->addRule([$this, 'validateDatetime'], 'Zadejte validní datum.');

		$this->addText('name', 'Jméno a příjmení')
			->setRequired('Zadejte jméno a příjmení');

		$this->addText('email', 'E-mail:')
			->setRequired('Zadejte e-mail');

		$this->addText('phone', 'Telefon:')
			->setRequired('Zadejte telefon');

		$this->addText('street', 'Ulice:');

		$this->addText('city', 'Město:');

		$this->addText('zipcode', 'PSČ:');

		$this->addText('invoice_company', 'Název firmy');
		$this->addText('invoice_street', 'Ulice:');
		$this->addText('invoice_city', 'Město:');
		$this->addText('invoice_zipcode', 'PSČ:');
		$this->addText('invoice_ic', 'IČ:');
		$this->addText('invoice_dic', 'DIČ:');

		$this->addTextArea('note', 'Poznámka:');

		$this->addSelect('state', 'Stav objednávky:', OrderManager::$states);

		$this->addText('shipping_price', 'Cena dopravy:')
			->setRequired(true)
			->addRule(Form::NUMERIC, 'Zadejte cenu dopravy');

		$this->addText('shipping_price_no_vat', 'Cena dopravy bez DPH:')
			->setRequired(true)
			->addRule(Form::FLOAT, 'Zadejte cenu dopravy bez DPH');

		$this->addText('payment_price', 'Cena platby:')
			->setRequired(true)
			->addRule(Form::NUMERIC, 'Zadejte cenu platby');

		$this->addText('payment_price_no_vat', 'Cena platby bez DPH:')
			->setRequired(true)
			->addRule(Form::FLOAT, 'Zadejte cenu platby bez DPH');

		$this->addText('discount', 'Sleva:')
			->addCondition(Form::FILLED)
				->addRule(Form::NUMERIC, 'Sleva musí být číslo.');

		$this->addText('discount_no_vat', 'Sleva bez DPH:')
			->addCondition(Form::FILLED)
				->addRule(Form::FLOAT, 'Sleva bez DPH musí být číslo.');

		$this->addRadioList('shipping', 'Způsob dopravy:', OrderManager::$shippings)->setRequired('Vyberte způsob dopravy.');
		$this->addRadioList('payment', 'Způsob platby:', OrderManager::$payments)->setRequired('Vyberte způsob platby.');

		$this->addText('package_number', 'Číslo balíku:');
		$this->addText('package_url', 'Webová adresa pro sledování zásilky:');

		$this->addSubmit('send', 'Uložit');
	}

	/**
	 * @param IControl $control
	 * @return bool
	 */
	public static function validateDatetime(IControl $control)
	{
		$value = $control->getValue();

		$exploded = explode(' ', $value);
		if(count($exploded) != 2)
			return false;

		$date = explode('.', $exploded[0]);

		if(count($date) != 3)
			return false;

		if(!checkdate($date[1], $date[0], $date[2]))
			return false;

		$time = explode(':', $exploded[1]);

		if(count($time) != 2)
			return false;

		return ($time[0] >= 0) && ($time[0] < 24) && ($time[1] >= 0) && ($time[1] < 60);
	}

}