<?php


namespace CMS\AdminModule\Forms;

use CMS\Model\CalendarProductManager;
use CMS\Model\LocaleManager;
use Nifty\Form\TranslatedForm as Form;

/**
 * Class CalendarProductForm
 * @package CMS\AdminModule\Forms
 */
class CalendarProductForm extends Form
{

    /**
	 * ProductForm constructor.
	 * @param LocaleManager $locales
	 */
    public function __construct(LocaleManager $locales)
    {
        parent::__construct($locales);

        $this->addTranslatedText('name', 'Název:')
            ->addRule(FORM::FILLED, 'Zadejte název.');

        $this->addText('price', 'Cena s DPH:')
            ->setRequired(true)
            ->addRule(Form::NUMERIC, 'Zadejte cenu s DPH.');

        $this->addText('price_no_vat', 'Cena bez DPH:')
            ->setRequired(true)
            ->addRule(Form::FLOAT, 'Zadejte cenu bez DPH.');

        $this->addCheckbox('active', 'Aktivní')
            ->setDefaultValue(true);

        $this->addCheckbox('on_stock', 'Skladem')
            ->setDefaultValue(true);

        $this->addSelect('category', 'Kategorie produktu:', CalendarProductManager::CATEGORIES)
            ->setPrompt('-- Vyberte kategorii produktu --')
            ->setRequired('Vyberte kategorii produktu');

        $this->addTranslatedTextArea('content', 'Popis produktu:');

        $this->addUpload("images", 'Nahrát obrázky:', true)
            ->setOmitted();

        $this->addSubmit('send', 'Uložit');
    }

    protected function attached($presenter)
    {
        parent::attached($presenter);

        if ($this->presenter->user->isAllowed('Settings', 'SEO')) {
            $this->addTranslatedText('title', 'Titulek:', 200);
            $this->addTranslatedText('keywords', 'Klíčová slova:', 200);
            $this->addTranslatedText('description', 'Popis:', 200);
        }
    }
}
