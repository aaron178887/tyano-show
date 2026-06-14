<?php


namespace CMS\AdminModule\Forms;


use CMS\Model\LocaleManager;
use Nette\Forms\IControl;
use Nifty\Form\TranslatedForm as Form;
use CMS\Model\ReservationManager;

/**
 * Class ReservationForm
 * @package CMS\AdminModule\Forms
 */
class ReservationForm extends Form
{

	/**
	 * ReservationForm constructor.
	 * @param LocaleManager $locales
	 */
	public function __construct(LocaleManager $locales)
	{
		parent::__construct($locales);

		$this->addTranslatedText('name', 'Jméno:')
			->addRule(FORM::FILLED, 'Zadejte jméno');

		$this->addText('phone', 'Telefon:')
			->setRequired('Zadejte telefon');

		$this->addText('email', 'E-mail:')
			->setRequired('Zadejte e-mail')
			->addRule(FORM::EMAIL, 'Zadaný e-mail nemá správný formát e-mailové adresy.');

		$this->addText('date', 'Datum:')
			->setRequired(true)
			->addRule([$this, 'validateDate'], 'Zadejte validní datum.');

		$this->addSelect('time', 'Čas:', ReservationManager::$times)
			->setPrompt('-- Vyberte čas --')
			->setRequired('Vyberte čas rezervace.');

		$this->addTranslatedTextArea('message', 'Zpráva:');

		$this->addSelect('state', 'Stav:', ReservationManager::$states);

		$this->addSubmit('send', 'Uložit');
	}

	/**
	 * @param IControl $control
	 * @return bool
	 */
	public static function validateDate(IControl $control)
	{
		$value = $control->getValue();

		$date = explode('.', $value);

		if(count($date) != 3)
			return false;

		return checkdate($date[1], $date[0], $date[2]);
	}

}
