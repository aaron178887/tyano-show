<?php


namespace CMS\AdminModule\Forms;


use CMS\Model\RoleManager;
use Nifty\Form\Form;

/**
 * Class UserForm
 * @package CMS\AdminModule\Forms
 */
class UserForm extends Form
{

	/**
	 * @var RoleManager
	 */
	protected $roles;

	/**
	 * UserForm constructor.
	 * @param RoleManager $roles
	 */
	public function __construct(RoleManager $roles)
	{
		parent::__construct();

		$this->roles = $roles;

		$this->addSubmit('send', 'Uložit');
		$this->addSubmit('send_email', 'Uložit a odeslat email');
	}

	public function addBasicFields()
	{
		$this->addText('email', 'E-mail:')
			->addRule(FORM::FILLED, 'Zadejte email uživatele')
			->addRule(Form::EMAIL, 'Zadejte platný email');

		$this->addText('username', 'Jméno:')
			->addRule(FORM::FILLED, 'Zadejte jméno uživatele')
			->addRule(Form::MIN_LENGTH, 'Jméno musí být alespoň 3 znaky dlouhé.', 3);

		$this->addSelect('role_id', 'Role:', $this->roles->findAll()->fetchPairs('id', 'name'))
			->setPrompt('--- Vyberte roli ---')
			->setRequired('Vyberte roli uživatele');

		$this->addCheckbox('active', 'Aktivní')
			->setDefaultValue(true);
	}

	public function addPasswordFields()
	{
		if(isset($this['password']))
			return;

		$this->addPassword('password', 'Heslo:')
			->addRule(FORM::FILLED, 'Zadejte heslo uživatele')
			->addRule(Form::MIN_LENGTH, 'Heslo musí být alespoň 8 znaků dlouhé.', 8);

		$this->addPassword('password2', 'Heslo znovu:')
			->addRule(FORM::FILLED, 'Zadejte heslo znovu')
			->addRule(Form::EQUAL, 'Hesla se neshodují', $this['password'])
			->setOmitted();

	}

}
 