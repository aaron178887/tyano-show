<?php

use Nette\Application\UI\Form;
use Nette\Utils\Html;

class AntiSpamControl extends \Nette\Forms\Controls\TextInput
{

	protected $antispamValue;

	public function __construct($label = NULL, $antispamValue)
	{
		parent::__construct($label);
		$this->addRule(Form::EQUAL, 'Vyplňte správně antispam', $antispamValue);
		$this->antispamValue = $antispamValue;
	}

	public function getControl()
	{
		$input = parent::getControl();

		$this->getControlPrototype()
			->setAttribute('placeholder', 'Vepiště "antispam".')
			->addClass('form-control');

		$container = Html::el('div');
		$control = Html::el('div')->setId('antispam-'.$this->htmlId);

		$this->label->setText($this->caption);
		$this->label->setFor($this->HtmlId);

		$control->add($this->label);
		$control->add($input);

		$container->add($control);

		$container->add(Html::el('script', array('type' => 'text/javascript'))->setHtml("
				document.getElementById('". 'antispam-' . $this->HtmlId ."').style.display = 'none';
				document.getElementById('" . $this->HtmlId. "').value = '" . $this->antispamValue . "';
			"));

		return $container;
	}

	public function getLabel($caption = NULL)
	{
		return NULL;
	}
}
