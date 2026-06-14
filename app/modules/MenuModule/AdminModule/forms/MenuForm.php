<?php


namespace CMS\AdminModule\Forms;


use CMS\Model\LocaleManager;
use Nifty\Form\TranslatedForm as Form;

/**
 * Class MenuForm
 * @package CMS\AdminModule\Forms
 */
class MenuForm extends Form
{

	/**
	 * MenuForm constructor.
	 * @param LocaleManager $localeManager
	 */
	public function __construct(LocaleManager $localeManager)
	{
		parent::__construct($localeManager);

		$this->addTranslatedText('name', 'Název:')
			->addRule(Form::FILLED, 'Zadejte název položky.');

		$this->addCheckbox('active', 'Aktivní')
			->setDefaultValue(true);

		$this->addSelect('item_id', 'Vyberte položku:', null, 3)
			->getControlPrototype()
				->addClass('form-control');

		$this->addText('url', 'Zadejte odkaz:')
			->setDefaultValue('http://')
			->getControlPrototype()
				->addClass('form-control');

		$this->addHidden('module');

		$this->addSubmit('send', 'Uložit');
	}

}
