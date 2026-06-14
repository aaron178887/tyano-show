<?php
/**
 * @author    Jakub Holub
 */

namespace CMS\AdminModule\Forms;


use Nifty\Form\Form;

/**
 * Class LoginForm
 * @package CMS\AdminModule\Forms
 */
class LoginForm extends Form
{

	/**
	 * LoginForm constructor.
	 */
	public function __construct()
	{
		parent::__construct();

		$this->addText('email', 'E-mail:')
			->addRule(Form::FILLED, 'Zadejte Váš e-mail.');
		$this->addPassword('password', 'Heslo:')
			->addRule(Form::FILLED, 'Zadejte Vaše heslo.');

		$this->addSubmit('send', 'Přihlásit se');
	}
}
