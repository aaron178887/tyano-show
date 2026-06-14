<?php

namespace Nifty\Form;


use CMS\Model\LocaleManager;
use Nette\Forms\Controls;


/**
 * Class TranslatedForm
 * @package Nifty\Form
 */
class TranslatedForm extends Form
{

	/** @var LocaleManager  */
	protected $localeManager;

	/**
	 * TranslatedForm constructor.
	 * @param LocaleManager $localeManager
	 */
	public function __construct(LocaleManager $localeManager)
	{
		parent::__construct();

		$this->localeManager = $localeManager;
	}

	/**
	 * @param $name
	 * @param $locale
	 * @return string
	 */
	public function getControlName($name, $locale)
	{
		if ( $locale == $this->localeManager->getDefaultLocale() )
			return $name;
		return $name . '_' . $locale;
	}

	/**
	 * @param $name
	 * @param $label
	 * @param null $maxLength
	 * @param null $class
	 * @return \Nette\ComponentModel\IComponent
	 */
	public function addTranslatedText($name, $label, $maxLength = null, $class = null)
	{
		foreach($this->localeManager->getLocales() as $locale){
			$locName = $this->getControlName($name, $locale);
			$this->addText($locName, $label);

			$this[$locName]->getControlPrototype()
				->addData('locale', $locale)
				->addData('translate', 1);

			if ( $locale != $this->localeManager->getDefaultLocale() )
				$this[$locName]->getControlPrototype()->addStyle('display', 'none');


			if($class)
				$this[$locName]->getControlPrototype()->addClass($class);
		}

		return $this[$name];
	}

	/**
	 * @param $name
	 * @param $label
	 * @param null $class
	 * @return \Nette\ComponentModel\IComponent
	 */
	public function addTranslatedTextArea($name, $label, $class = NULL)
	{
		foreach($this->localeManager->getLocales() as $locale){
			$locName = $this->getControlName($name, $locale);
			$this->addTextArea($locName, $label);

			$this[$locName]->getControlPrototype()
				->addData('locale', $locale)
				->addData('translate', 1);

			if ( $locale != $this->localeManager->getDefaultLocale() )
				$this[$locName]->getControlPrototype()->addStyle('display', 'none');

			if($class)
				$this[$locName]->getControlPrototype()->addClass($class);
		}

		return $this['name'];
	}
}
