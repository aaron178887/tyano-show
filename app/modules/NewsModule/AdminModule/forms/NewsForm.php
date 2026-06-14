<?php


namespace CMS\AdminModule\Forms;


use CMS\Model\LocaleManager;
use Nette\Forms\IControl;
use Nifty\Form\TranslatedForm as Form;

/**
 * Class NewsForm
 * @package CMS\AdminModule\Forms
 */
class NewsForm extends Form
{

	/**
	 * NewsForm constructor.
	 * @param LocaleManager $locales
	 */
	public function __construct(LocaleManager $locales)
	{
		parent::__construct($locales);

		$this->addTranslatedText('name', 'Název:')
			->addRule(FORM::FILLED, 'Zadejte název stránky');

		$this->addTranslatedText('slug', 'Odkaz:')
			->addRule(FORM::FILLED, 'Zadejte odkaz stránky');

		$this->addText('published', 'Publikováno:')
			->addCondition(Form::FILLED)
				->addRule([$this, 'validateDatetime'], 'Zadejte validní datum a čas publikování.');

		$this->addUpload('image', 'Obrázek článku:')
			->addCondition(Form::FILLED)
				->addRule(Form::IMAGE, 'Vyberte validní obrázek.');

		$this->addCheckbox('active', 'Aktivní')
			->setValue(true);

		$this->addCheckbox('hp', 'Zobrazit na hlavní stránce')
			->setValue(true);

		$this->addTranslatedTextArea('perex', 'Perex:');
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
 