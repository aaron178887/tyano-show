<?php


namespace CMS\AdminModule\Presenters;


use CMS\AdminModule\Forms\AddLocaleForm;
use CMS\AdminModule\Forms\AddPhraseForm;
use CMS\AdminModule\Forms\ImportForm;
use CMS\Model\NeonManager;
use Nette\Application\Responses\FileResponse;
use Nifty\Form\Form;
use Kdyby\Translation\CatalogueCompiler;

/**
 * Class DictionaryPresenter
 * @package CMS\AdminModule\Presenters
 */
class DictionaryPresenter extends SecuredPresenter
{

	/** @var  NeonManager @inject */
	public $neonManager;

	/** @var  CatalogueCompiler @inject */
	public $catalogueCompiler;

	public function startup()
	{
		parent::startup();

		$this->catalogueCompiler->invalidateCache();
	}

	public function actionDefault()
	{
		$locales = $this->localeManager->getLocales();
		$dictionaries = $this->localeManager->getDictionaries();

		foreach ( $dictionaries as $key => $langs )
			foreach ( $locales as $locale )
				$this['dictionaryForm']->addText($key . '_' . $locale)
					->setDefaultValue(isset($langs[$locale]) ? $langs[$locale] : null);

		$this->template->dictionaries = $dictionaries;
		$this->template->locales = $locales;
	}

	/**
	 * @return Form
	 */
	protected function createComponentDictionaryForm()
	{
		$form = new Form();

		$form->addSubmit('send', 'Uložit');

		$form->onSuccess[] = $this->dictionaryFormSubmitted;

		return $form;
	}

	/**
	 * @param $form
	 * @param $values
	 */
	public function dictionaryFormSubmitted($form, $values)
	{
		$dictionary = [];

		foreach ( $values as $name => $value ) {
			list($phrase, $locale) = explode('_', $name);

			if ( !empty($value) || $this->localeManager->getDefaultLocale() == $locale )
				$dictionary[$locale][$phrase] = $value;
		}

		foreach ( $dictionary as $locale => $data )
			$this->localeManager->saveDictionary($locale, $data);

		$this->flashMessage('Slovník byl úspěšně uložen.', 'success');
		$this->redirect('this');
	}

	/**
	 * @return AddPhraseForm
	 */
	protected function createComponentAddPhraseForm()
	{
		$form = new AddPhraseForm();

		$form->onSuccess[] = $this->addPhraseFormSubmitted;

		return $form;
	}

	/**
	 * @param $form
	 * @param $values
	 */
	public function addPhraseFormSubmitted($form, $values)
	{
		$dictionaries = $this->localeManager->getDictionaries();

		if ( array_key_exists($values->key, $dictionaries) )
			$this->flashMessage('Slovo s tímto klíčem již existuje', 'danger');
		else {

			foreach ( $this->localeManager->getLocales() as $locale ) {
				$dictionary = $this->localeManager->getDictionary($locale);
				$dictionary[$values->key] = '';
				$this->localeManager->saveDictionary($locale, $dictionary);
			}

			$this->flashMessage('Slovo bylo úspěšně přidáno.', 'success');
			$this->redirect('this');
		}
	}

	/**
	 * @return AddLocaleForm
	 */
	protected function createComponentAddLocaleForm()
	{
		$form = new AddLocaleForm();

		$form->onSuccess[] = $this->addLocaleFormSubmitted;

		return $form;
	}

	/**
	 * @param $form
	 * @param $values
	 */
	public function addLocaleFormSubmitted($form, $values)
	{
		try {
			$this->localeManager->addLocale($values->locale);
			$this->flashMessage('Jazyk byl úspěšně přidán', 'success');
		} catch ( \Exception $e ) {
			$this->flashMessage('Tento jazyk již existuje.', 'danger');
		}

		$this->redirect('this');
	}

	/**
	 * @param $locale
	 * @throws \Exception
	 */
	public function handleDeleteLocale($locale)
	{
		try {
			$this->localeManager->deleteLocale($locale);
			$this->flashMessage('Jazyk byl úspěšně odstraněn.', 'success');
		} catch ( Exception $e ) {
			$this->flashMessage('Tento jazyk neexistuje', 'danger');
		}

		$this->redirect('this');
	}

	/**
	 * @param $locale
	 * @throws \PHPExcel_Exception
	 * @throws \PHPExcel_Writer_Exception
	 */
	public function handleExport($locale)
	{
		$dictionaries = $this->localeManager->getDictionaries();

		$dictionary = [];

		foreach ( $dictionaries as $key => $langs )
			if ( isset($langs[$locale]) )
				$dictionary[$key] = $langs[$locale];
			else
				$dictionary[$key] = '';

		$objPHPExcel = new \PHPExcel();

		$objPHPExcel->setActiveSheetIndex(0);

		$row = 1;
		foreach ( $dictionary as $key => $phrase ) {
			$objPHPExcel->getActiveSheet()->SetCellValue('A' . $row, $key);
			$objPHPExcel->getActiveSheet()->SetCellValue('B' . $row, $phrase);
			$row++;
		}

		$objWriter = new \PHPExcel_Writer_Excel2007($objPHPExcel);
		$file = $this->context->parameters['UPLOADS_DIR'] . '/' . $locale . '.xlsx';
		$objWriter->save($file);

		$this->sendResponse(new FileResponse($file));
	}

	/**
	 * @return ImportForm
	 */
	protected function createComponentImportForm()
	{
		$form = new ImportForm();

		$form->onSuccess[] = $this->importFormSubmitted;

		return $form;
	}

	/**
	 * @param $form
	 * @param $values
	 */
	public function importFormSubmitted($form, $values)
	{
		if ( !$this->localeManager->isLocale($values->locale) ) {
			$this->flashMessage('Tento jazyk neexistuje', 'danger');
			$this->redirect('this');
		}

		try {
			$inputFileType = \PHPExcel_IOFactory::identify($values->file);
			$objReader = \PHPExcel_IOFactory::createReader($inputFileType);
			$objPHPExcel = $objReader->load($values->file);
		}
		catch ( \Exception $e ) {
			$this->flashMessage('Soubor není validní.', 'danger');
			$this->redirect('this');
		}

		$sheet = $objPHPExcel->getSheet(0);
		$highestRow = $sheet->getHighestRow();

		$newDict = [];

		for ( $row = 1; $row <= $highestRow; $row++ ) {
			$key = $objPHPExcel->getActiveSheet()->GetCell('A' . $row)->getValue();
			$value = $objPHPExcel->getActiveSheet()->GetCell('B' . $row)->getValue();
			if ( !$key )
				continue;
			$newDict[$key] = $value;
		}

		$this->localeManager->saveDictionary($values->locale, $newDict);

		$this->flashMessage('Lokalizace byla úspěšně importována', 'success');
		$this->redirect('this');
	}
}
