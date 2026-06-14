<?php

namespace CMS\AdminModule\Forms;


use Nifty\Form\Form;

/**
 * Class SettingsForm
 * @package CMS\AdminModule\Forms
 */
class SettingsForm extends Form
{

	/**
	 * SettingsForm constructor.
	 */
	public function __construct()
	{
		parent::__construct();

		$this->addText('name', 'Název stránky:')
			->addRule(FORM::FILLED, 'Zadejte název stránky');

		$this->addText('keywords', 'Klíčová slova:', null, 200)
			->setOption('description', 'Jednotlivá klíčová slova oddělujte čárkou. Max. 200 znaků.');

		$this->addText('description', 'Popis:', null, 200)
			->setOption('description', 'Max. 200 znaků.');

		$this->addText('email', 'Email na administrátora:')
			->setOption('description', 'Jednotlivé emaily oddělujte středníkem.');

		$this->addText('analytics', 'Google analytics ID:');

		$this->addText('ppl_price', 'Cena s DPH:')
			->setRequired('Zadejte cenu s DPH pro PPL.')
			->addRule(FORM::FLOAT, 'Cena s DPH pro PPL musí být číslo.');

		$this->addText('ppl_price_novat', 'Cena bez DPH:')
			->setRequired('Zadejte Cenu bez DPH pro PPL.')
			->addRule(FORM::FLOAT, 'Cena bez DPH pro PPL musí být číslo.');

		$this->addText('osobni_prevzeti_price', 'Cena s DPH:')
			->setRequired('Zadejte cenu s DPH pro osobní převzetí.')
			->addRule(FORM::FLOAT, 'Cena s DPH pro osobní převzetí musí být číslo.');

		$this->addText('osobni_prevzeti_price_novat', 'Cena bez DPH:')
			->setRequired('Zadejte Cenu bez DPH pro osobní převzetí.')
			->addRule(FORM::FLOAT, 'Cena bez DPH pro osobní převzetí musí být číslo.');

		$this->addText('zasilkovna_price', 'Cena s DPH:')
			->setRequired('Zadejte cenu s DPH pro Zásilkovnu.')
			->addRule(FORM::FLOAT, 'Cena s DPH pro Zásilkovnu musí být číslo.');

		$this->addText('zasilkovna_price_novat', 'Cena bez DPH:')
			->setRequired('Zadejte cenu bez DPH pro Zásilkovnu.')
			->addRule(FORM::FLOAT, 'Cena bez DPH pro Zásilkovnu musí být číslo.');

		$this->addText('zasilkovna_address_price', 'Cena s DPH:')
			->setRequired('Zadejte cenu s DPH pro Zásilkovnu na adresu.')
			->addRule(FORM::FLOAT, 'Cena s DPH pro Zásilkovnu na adresu musí být číslo.');

		$this->addText('zasilkovna_address_price_novat', 'Cena bez DPH:')
			->setRequired('Zadejte cenu bez DPH pro Zásilkovnu na adresu.')
			->addRule(FORM::FLOAT, 'Cena bez DPH pro Zásilkovnu na adresu musí být číslo.');

		$this->addText('prevod_price', 'Cena s DPH:')
			->setRequired('Zadejte cenu s DPH pro převod na účet.')
			->addRule(FORM::FLOAT, 'Cena s DPH pro převod na účet musí být číslo.');

		$this->addText('prevod_price_novat', 'Cena bez DPH:')
			->setRequired('Zadejte cenu bez DPH pro převod na účet.')
			->addRule(FORM::FLOAT, 'Cena bez DPH pro převod na účet musí být číslo.');

		$this->addText('dobirka_price', 'Cena s DPH:')
			->setRequired('Zadejte cenu s DPH pro dobírku.')
			->addRule(FORM::FLOAT, 'Cena s DPH pro dobírku musí být číslo.');

		$this->addText('dobirka_price_novat', 'Cena bez DPH:')
			->setRequired('Zadejte cenu bez DPH pro dobírku.')
			->addRule(FORM::FLOAT, 'Cena bez DPH pro dobírku musí být číslo.');

		$this->addText('na_prodejne_price', 'Cena s DPH:')
			->setRequired('Zadejte cenu s DPH pro platbu na prodejně.')
			->addRule(FORM::FLOAT, 'Cena s DPH pro platbu na prodejně musí být číslo.');

		$this->addText('na_prodejne_price_novat', 'Cena bez DPH:')
			->setRequired('Zadejte cenu bez DPH pro platbu na prodejně.')
			->addRule(FORM::FLOAT, 'Cena bez DPH pro platbu na prodejně musí být číslo.');

		$this->addText('kartou_price', 'Cena s DPH:')
			->setRequired('Zadejte cenu s DPH pro platbu kartou.')
			->addRule(FORM::FLOAT, 'Cena s DPH pro platbu kartou musí být číslo.');

		$this->addText('kartou_price_novat', 'Cena bez DPH:')
			->setRequired('Zadejte cenu bez DPH pro platbu kartou.')
			->addRule(FORM::FLOAT, 'Cena bez DPH pro platbu kartou musí být číslo.');

		$this->addSubmit('send', 'Uložit')
			->getControlPrototype()
				->addClass('pull-right btn-lg btn-primary');
	}

}
