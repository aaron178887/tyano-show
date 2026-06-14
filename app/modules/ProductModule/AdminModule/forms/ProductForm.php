<?php


namespace CMS\AdminModule\Forms;


use CMS\Model\LocaleManager;
use CMS\Model\ProductCategoryManager;
use Nifty\Form\TranslatedForm as Form;

/**
 * Class ProductForm
 * @package CMS\AdminModule\Forms
 */
class ProductForm extends Form
{

    /**
	 * ProductForm constructor.
	 * @param LocaleManager $locales
	 */
    public function __construct(LocaleManager $locales, ProductCategoryManager $productCategories)
    {
        parent::__construct($locales);

        $this->addTranslatedText('name', 'Název:')
            ->addRule(FORM::FILLED, 'Zadejte název.');

        $this->addTranslatedText('slug', 'Odkaz:')
            ->addRule(FORM::FILLED, 'Zadejte odkaz.');

        $this->addText('price', 'Cena s DPH:')
            ->setRequired(true)
            ->addRule(Form::NUMERIC, 'Zadejte cenu s DPH.');

        $this->addText('price_no_vat', 'Cena bez DPH:')
            ->setRequired(true)
            ->addRule(Form::FLOAT, 'Zadejte cenu bez DPH.');

        $this->addSelect('category_id', 'Kategorie:', $productCategories->findAll()->order('name ASC')->fetchPairs('id', 'name'))
            ->setPrompt('-- Vyberte kategorii --')
            ->setRequired('Vyberte kategorii.');

        $this->addText('look', 'Vzhled:')
            ->setRequired('Zadejte vzhled.');

        $this->addText('size', 'Velikost:')
            ->setRequired('Zadejte velikost.');

        $this->addText('color', 'Barva:')
            ->setRequired('Zadejte barvu.');

        $this->addText('material', 'Materiál:')
            ->setRequired('Zadejte materiál.');

        $this->addText('brand', 'Značka:')
            ->setRequired('Zadejte značku.');

        $this->addCheckbox('active', 'Aktivní')
            ->setValue(true);

        $this->addTranslatedTextArea('content', 'Popis produktu:');

        $this->addTranslatedTextArea('package_content', 'Obsah balení:');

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