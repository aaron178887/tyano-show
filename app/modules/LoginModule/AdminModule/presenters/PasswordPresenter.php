<?php

namespace CMS\AdminModule\Presenters;


use CMS\Model\SystemSettingsManager;
use CMS\Model\UserManager;
use Nette\Mail\Message;
use Nette\Mail\SendmailMailer;
use Nifty\Form\Form;

/**
 * Class PasswordPresenter
 * @package CMS\FrontModule\Presenters
 */
class PasswordPresenter extends BasePresenter
{

	/** @var  UserManager @inject */
	public $users;

	/** @var  SystemSettingsManager @inject */
	public $systemSettings;

	public function actionDefault()
	{
		if ( $this->user->isLoggedIn() )
			$this->redirect('Default:default');
	}

	/**
	 * @return LoginForm
	 */
	protected function createComponentEmailForm()
	{
		$form = new Form();

		$form->addText('email', 'Přihlašovací email:')
			->setRequired('Zadejte Váš přihlašovací email.')
			->addRule(Form::EMAIL, 'Zadejte Váš přihlašovací email ve správném tvaru.');

		$form->addSubmit('send', 'Odeslat');

		$form->onSuccess[] = $this->emailFormSubmitted;

		return $form;
	}

	/**
	 * @param $form
	 * @param $values
	 */
	public function emailFormSubmitted($form, $values)
	{

		$user = $this->users->findOneBy(['email' => $values->email]);

		if ( !$user ) {
			$this->flashMessage('Účet s tímto emailem neexistuje.', 'danger');
			$this->redirect('this');
		}

		$token = md5($user->email . $user->username . $user->id);
		$link = $this->link('//Recover:default', ['token' => $token]);


		$mail = new Message();
		$mail->setFrom($this->systemSettings->getAdminMail())
			->setSubject('Odkaz pro obnovení hesla')
			->addTo($values->email)
			->setHtmlBody('<a href="' . $link . '">' . $link . '</a>');

		$mailer = new SendmailMailer();
		$mailer->send($mail);

		$this->flashMessage('Na Váš email byl odeslán odkaz pro obnovení hesla.', 'success');
		$this->redirect('Default:default');

	}

}
