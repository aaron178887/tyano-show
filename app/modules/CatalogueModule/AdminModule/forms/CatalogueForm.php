<?php


namespace CMS\AdminModule\Forms;


use CMS\Model\LocaleManager;
use Nifty\Form\TranslatedForm as Form;
use CMS\Model\CatalogueManager;
use CMS\Model\BrandManager;
use CMS\Model\SizeManager;
use CMS\Model\CollectionManager;

/**
 * Class CatalogueForm
 * @package CMS\AdminModule\Forms
 */
class CatalogueForm extends Form
{

    /**
	 * CatalogueForm constructor.
	 * @param LocaleManager $locales
	 */
    public function __construct(LocaleManager $locales, BrandManager $brands, SizeManager $sizes, CollectionManager $collections)
    {
        parent::__construct($locales);

        $this->addTranslatedText('name', 'Název:')
            ->addRule(FORM::FILLED, 'Zadejte název.');

        $this->addTranslatedText('slug', 'Odkaz:')
            ->addRule(FORM::FILLED, 'Zadejte odkaz.');

        $this->addSelect('category', 'Kategorie produktu:', CatalogueManager::CATEGORIES)
            ->setPrompt('-- Vyberte kategorii produktu --')
            ->setRequired('Vyberte kategorii produktu');

        $this->addText('price_buy', 'Cena prodej:')
            ->setRequired('Zadejte prodejní cenu.')
            ->addRule(Form::NUMERIC, 'Zadejte prodejní cenu.');
        
        $this->addText('price_lend', 'Cena půjčení:')
            ->addConditionOn($this['category'], Form::EQUAL, [0, 1, 2, 3, 4, 5])
                ->toggle('input-price-lend')
                ->setRequired('Zadejte cenu půjčení.')
                ->addRule(Form::NUMERIC, 'Zadejte cenu půjčení.');

        $this->addSelect('shape', 'Tvar postavy:', CatalogueManager::SHAPES)
            ->setPrompt('-- Vyberte tvar postavy --')
            ->addConditionOn($this['category'], Form::EQUAL, [0, 6])
                ->toggle('input-shape')
                ->setRequired('Vyberte tvar postavy');

        $this->addSelect('color', 'Barva:', CatalogueManager::COLORS)
            ->setPrompt('-- Vyberte barvu --')
            ->addConditionOn($this['category'], Form::EQUAL, [0, 1, 2, 3, 4, 6])
                ->toggle('input-color')
                ->setRequired('Vyberte barvu');

        $this->addSelect('brand_id', 'Značka:', $brands->findAll()->order('name ASC')->fetchPairs('id', 'name'))
            ->setPrompt('-- Vyberte značku --')
            ->addConditionOn($this['category'], Form::EQUAL, [0, 1, 4, 5, 6])
                ->toggle('input-brand')
                ->setRequired('Vyberte značku.');

        $this->addSelect('collection_id', 'Kolekce:', $collections->findAll()->order('name ASC')->fetchPairs('id', 'name'))
            ->setPrompt('-- Vyberte kolekci --')
            ->addConditionOn($this['category'], Form::EQUAL, [0, 5, 6])
                ->toggle('input-collection')
                ->setRequired('Vyberte kolekci.');

        $this->addCheckboxList('sizes', 'Velikosti:', $sizes->findAll()->order('name ASC')->fetchPairs('id', 'name'))
            ->addConditionOn($this['category'], Form::EQUAL, [0, 1, 2, 3, 5, 6])
                ->toggle('input-size');

        foreach (CatalogueManager::TRENDS as $trendID => $trend) {
            $this->addCheckbox('trend_' . $trendID, $trend)
                ->setDefaultValue(false)
                ->addConditionOn($this['category'], Form::EQUAL, [0, 6])
                    ->toggle('input-trends');
        }

        $this->addCheckbox('color_same_as_image', 'Barva odpovídá fotografii')
            ->addConditionOn($this['category'], Form::EQUAL, [6])
                ->toggle('input-color_same_as_image');

        $this->addCheckbox('active', 'Aktivní')
            ->setValue(true);

        $this->addCheckbox('sale', 'Výprodej')
            ->setValue(false);

        $this->addTranslatedTextArea('content', 'Popis šatů:');

        $this->addUpload("images", 'Nahrát obrázky:', true)
            ->setOmitted();

        $this->addUpload('cabin', 'Fotografie do iKabinky');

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
