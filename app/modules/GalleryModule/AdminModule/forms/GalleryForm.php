<?php


namespace CMS\AdminModule\Forms;


use CMS\Model\LocaleManager;
use Nifty\Form\TranslatedForm as Form;

/**
 * Class GalleryForm
 * @package CMS\AdminModule\Forms
 */
class GalleryForm extends Form
{

	/**
	 * GalleryForm constructor.
	 * @param LocaleManager $localeManager
	 */
	public function __construct(LocaleManager $localeManager)
	{
		parent::__construct($localeManager);

		$this->addTranslatedText('name', 'Název:')
			->addRule(FORM::FILLED, 'Zadejte název stránky');

		$this->addTranslatedText('slug', 'Odkaz:')
			->addRule(FORM::FILLED, 'Zadejte odkaz stránky');

		$this->addUpload('images', 'Nahrát obrázky:', true)
			->setOmitted();

		$this->addRadioList('watermark', 'Vyberte pozici vodoznaku:', [
			'lefttop'     => '',
			'top'         => '',
			'righttop'    => '',
			'left'        => '',
			'center'      => '',
			'right'       => '',
			'leftbottom'  => '',
			'bottom'      => '',
			'rightbottom' => '',
			'none'        => 'Bez vodoznaku',
		])
			->setDefaultValue('none')
			->addRule(Form::FILLED, 'Vyberte pozici vodoznaku.');

		$this->addSubmit('upload', 'Nahrát');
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

}
