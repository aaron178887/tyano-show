<?php


namespace CMS\AdminModule\Presenters;

use CMS\AdminModule\Forms\UserForm;
use CMS\AdminModule\Grids\UserGrid;
use CMS\Model\SystemSettingsManager;
use CMS\Model\UserManager;
use CMS\Model\RoleManager;
use Nette\Mail\Message;
use Nette\Mail\SendmailMailer;
use Nette\Utils\Random;

/**
 * Class UserPresenter
 * @package CMS\AdminModule\Presenters
 */
class UserPresenter extends UserModulePresenter
{

	/** @var  UserManager @inject */
	public $users;

	/** @var  RoleManager @inject */
	public $roles;

	/** @var  SystemSettingsManager @inject */
	public $systemSettings;

	public function actionNew()
	{
		$this['userForm']->addBasicFields();
		$this['userForm']->addPasswordFields();
	}

	/**
	 * @param $id
	 */
	public function actionEdit($id)
	{
		$this['userForm']->addBasicFields();

		$user = $this->users->findOneBy(['id' => $id]);

		if(!$user){
			$this->flashMessage('Tento uživatel neexistuje!', 'danger');
			$this->redirect('User:default');
		}

		$this['userForm']->setDefaults($user);

		$this->template->userInfo = $user;
	}

	/**
	 * @param $id
	 */
	public function actionChangePassword($id)
	{
		$this['userForm']->addPasswordFields();

		$user = $this->users->findOneBy(['id' => $id]);

		if(!$user){
			$this->flashMessage('Tento uživatel neexistuje!', 'danger');
			$this->redirect('User:default');
		}

		$this['userForm']->setDefaults($user);

		$this->template->userInfo = $user;
	}

	public function handleRefreshRoles()
	{
		if ( $this->isAjax() ) {
			$this->redrawControl('roles');
			$this->redrawControl('userForm');
		}
	}

	protected function sendLoginMail($email, $password, $message)
	{
		$template = $this->createTemplate();
		$template->setFile(__DIR__ . '/../templates/User/mail/login.latte');
		$template->email = $email;
		$template->password = $password;

		if ( !($adminMail = $this->systemSettings->getAdminMail()) ) {
			$this->flashMessage('Není nastaven email administrátora, a proto nelze odeslat email', 'danger');
			$this->redirect('this');
		}

		$mailer = new SendmailMailer();

		$mail = new Message();
		$mail->setFrom('Admin <' . $adminMail . '>')
			->addTo($email)
			->setSubject($message)
			->setHtmlBody((string) $template);

		$mailer->send($mail);
	}

	/**
	 * @param $id
	 */
	public function handleGeneratePassword($id)
	{
		if ( !$this->user->isAllowed('User', 'generatePassword') ) {
			$this->flashMessage('Nemáte dostatečné oprávnění na tuto akci.', 'danger');
			$this->redirect('this');
		}

		$user = $this->users->findOneBy(array('id' => $id));

		if ( !$user ) {
			$this->flashMessage('Tento uživatel neexistuje', 'danger');
			$this->redirect('this');
		}

		$password = Random::generate(8);

		$this->users->changePassword($user->id, $password);
		$this->sendLoginMail($user->email, $password, 'Nové heslo do systému');

		$this->flashMessage('Heslo bylo úspěšně vygenerováno a zasláno na email.', 'success');
		$this->redirect('this');
	}

	/**
	 * @return UserForm
	 */
	protected function createComponentUserForm()
	{
		$form = new UserForm($this->roles);
		if ( $this->action === 'new' )
			$form->onSuccess[] = $this->userFormSubmitted;
		else if ( $this->action === 'edit' )
			$form->onSuccess[] = $this->editUserFormSubmitted;
		else if ( $this->action === 'changePassword')
			$form->onSuccess[] = $this->changePasswordFormSubmitted;

		return $form;
	}

	/**
	 * @param $form
	 */
	public function userFormSubmitted($form)
	{
		$values = (array) $form->getValues();

		if ( $this->users->findOneBy(['email' => $values['email']]) ) {
			$form->addError('Uživatel s tímto emailem již existuje.');

			return;
		}

		$this->users->addUser((array) $values);

		if ( $form->submitted->getValue() == 'Uložit a odeslat email' ) {
			$this->sendLoginMail($values['email'], $values['password'], 'Účet v systému byl založen');
		}

		$this->flashMessage('Uživatel byl úspěšně vytvořen.', 'success');
		$this->redirect('User:default');
	}

	/**
	 * @param $form
	 */
	public function editUserFormSubmitted($form)
	{
		$values = $form->getValues();

		$id = $this->getParameter('id');

		if ( $this->users->findAll()->where('id != ?', $id)->where('email', $values['email'])->count() ) {
			$form->addError('Uživatel s tímto emailem již existuje.');

			return;
		}

		$values['id'] = $id;

        $user = $this->users->findOneBy(['id' => $id]);
        $user->update((array) $values);

		$this->flashMessage('Uživatel byl úspěšně upraven.', 'success');
		$this->redirect('User:default');
	}

	/**
	 * @param $form
	 */
	public function changePasswordFormSubmitted($form)
	{
		$values = (array) $form->getValues();

		$id = $this->getParameter('id');

		$this->users->changePassword($id, $values['password']);

		$this->flashMessage('Heslo bylo úspěšně změněno.', 'success');
		$this->redirect('User:default');
	}

	/**
	 * @return UserGrid
	 */
	protected function createComponentUserGrid()
	{
		return new UserGrid($this->users, $this->roles, $this->systemSettings);
	}
}
