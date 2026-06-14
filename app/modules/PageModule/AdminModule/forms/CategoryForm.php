<?php


namespace CMS\AdminModule\Forms;


use CMS\Model\LocaleManager;
use Nifty\Form\TranslatedForm as Form;

/**
 * Class CategoryForm
 * @package CMS\AdminModule\Forms
 */
class CategoryForm extends Form
{

	/**
	 * CategoryForm constructor.
	 * @param LocaleManager $localeManager
	 */
	public function __construct(LocaleManager $localeManager)
	{
		parent::__construct($localeManager);

		$this->addTranslatedText('name', 'Název:')
			->addRule(FORM::FILLED, 'Zadejte název stránky');

		$this->addTranslatedText('slug', 'Odkaz:')
			->addRule(FORM::FILLED, 'Zadejte odkaz stránky');

		$this->addTranslatedText('title', 'Titulek:', 200);
		$this->addTranslatedText('keywords', 'Klíčová slova:', null, 200);
		$this->addTranslatedText('description', 'Popis:', null, 200);

		$this->addSubmit('send', 'Uložit');
	}

}
 