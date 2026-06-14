<?php


namespace CMS\AdminModule\Forms;


use CMS\Model\LocaleManager;
use Nifty\Form\TranslatedForm as Form;

class SlideForm extends Form
{

	public function __construct(LocaleManager $locales)
	{
		parent::__construct($locales);

		$this->addTranslatedText('name', 'Nadpis:');

		$this->addTranslatedText('subtitle', 'Podnadpis:');

		$this->addText('button', 'Název tlačítka:');

		$this->addTranslatedText('url', 'Odkaz:');

		$this->addUpload('image', 'Obrázek:');
		$this->addUpload('image_product', 'Obrázek produktu:');

		$this->addSubmit('send', 'Uložit');
	}

}
