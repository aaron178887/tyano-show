<?php
/**
 * @author    Jakub Holub
 */

namespace CMS\AdminModule\Presenters;


use CMS\AdminModule\Forms\LoginForm;
use CMS\Model\UserManager;
use Nette\Application\UI\Form;
use Nette\Security\AuthenticationException;

/**
 * Class LoginPresenter
 * @package CMS\AdminModule\Presenters
 */
class LoginPresenter extends BasePresenter
{

	/**    @var UserManager @inject */
	public $users;

	/**
	 * @return LoginForm
	 */
	protected function createComponentLoginForm()
	{
		$form = new LoginForm();
		$form->onSuccess[] = $this->loginFormSubmitted;

		return $form;
	}

	/**
	 * @param Form $form
	 */
	public function loginFormSubmitted(Form $form)
	{
		$values = $form->getValues();

		try {
			$this->users->login($values->email, $values->password);

			$this->flashMessage('Přihlášení proběhlo úspěšně.', 'success');
			$this->redirect('Default:');
		} catch ( AuthenticationException $e ) {
			$form->addError('Nesprávný e-mail nebo heslo.');
		}


	}
}
