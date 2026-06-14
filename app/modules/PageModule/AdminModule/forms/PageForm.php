<?php


namespace CMS\AdminModule\Forms;


use CMS\Model\CatalogueManager;
use CMS\Model\CategoryManager;
use CMS\Model\LocaleManager;
use Nette\Forms\IControl;
use Nifty\Form\TranslatedForm as Form;

/**
 * Class PageForm
 * @package CMS\AdminModule\Forms
 */
class PageForm extends Form
{

	/**
	 * PageForm constructor.
	 * @param CategoryManager $categories
	 * @param LocaleManager $locales
	 */
	public function __construct(CategoryManager $categories, LocaleManager $locales)
	{
		parent::__construct($locales);

		$this->addTranslatedText('name', 'Název:')
			->addRule(FORM::FILLED, 'Zadejte název stránky');

		$this->addTranslatedText('slug', 'Odkaz:')
			->addRule(FORM::FILLED, 'Zadejte odkaz stránky');

		$this->addSelect('category_id', 'Kategorie:', $categories->findAll()->order('id DESC')->fetchPairs('id', 'name'))
			->setPrompt('-- Nezařazeno --');

		$this->addText('published', 'Publikováno:')
			->addCondition(Form::FILLED)
				->addRule([$this, 'validateDatetime'], 'Zadejte validní datum a čas publikování.');

		$this->addSelect('trend_id', 'Trend', ([null => '-- vyberte si --']+CatalogueManager::TRENDS));

		$this->addCheckbox('active', 'Aktivní')
			->setValue(true);

		$this->addTranslatedTextArea('content', 'Obsah:');

		$this->addSubmit('send', 'Uložit');
	}

	protected function attached($presenter)
	{
		parent::attached($presenter);

		if ( $this->presenter->user->isAllowed('Settings', 'SEO') ) {
			$this->addTranslatedText('title', 'Titulek:', 200);
			$this->addTranslatedText('keywords', 'Klíčová slova:', 200);
			$this->addTranslatedText('description', 'Popis:', 200);
		}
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
 