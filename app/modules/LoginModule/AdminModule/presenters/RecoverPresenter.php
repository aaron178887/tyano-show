<?php

namespace CMS\AdminModule\Presenters;


use CMS\Model\UserManager;
use Nifty\Form\Form;

/**
 * Class RecoverPresenter
 * @package CMS\FrontModule\Presenters
 */
class RecoverPresenter extends BasePresenter
{

	/** @var  UserManager @inject */
	public $users;

	/** @var  @persistent */
	public $token;

	public function actionDefault()
	{
		if ( $this->user->isLoggedIn() )
			$this->redirect('Default:default');
	}

	/**
	 * @return LoginForm
	 */
	protected function createComponentPasswordForm()
	{
		$form = new Form();

		$form->addPassword('password', 'Heslo:')
			->setRequired('Zadejte Vaše heslo.');

		$form->addPassword('password2', 'Heslo znovu:')
			->setOmitted()
			->setRequired('Zadejte znovu Vaše heslo.')
			->addRule(Form::EQUAL, 'Hesla se musí shodovat.', $form['password']);

		$form->addSubmit('send', 'Nastavit heslo');

		$form->onSuccess[] = $this->passwordFormSubmitted;

		return $form;
	}

	/**
	 * @param $form
	 * @param $values
	 */
	public function passwordFormSubmitted($form, $values)
	{

		$user = $this->users->findAll()
			->where('md5(CONCAT(email, username, id))', $this->token)
			->fetch();

		if ( !$user ) {
			$this->flashMessage('Tento odkaz není platný.', 'danger');
			$this->redirect('this');
		}

		$this->users->changePassword($user->id, $values->password);
		$this->flashMessage('Heslo bylo změněno. Nyní se můžete přihlásit.', 'success');
		$this->redirect('Login:default');

	}

}
