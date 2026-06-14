<?php

namespace CMS\AdminModule\Grids;


use CMS\Model\RoleManager;
use CMS\Model\SystemSettingsManager;
use CMS\Model\UserManager;
use Nette\Utils\Html;
use Nette\Utils\Random;
use NiftyGrid\DataSource\NDataSource;
use NiftyGrid\Grid;

/**
 * Class UserGrid
 * @package CMS\AdminModule\Grids
 */
class UserGrid extends Grid
{

	/** @var UserManager */
	protected $users;

	/** @var RoleManager */
	protected $roles;

	/** @var SystemSettingsManager */
	protected $systemSettings;

	/**
	 * UserGrid constructor.
	 * @param UserManager $users
	 * @param RoleManager $roles
	 * @param SystemSettingsManager $systemSettings
	 */
	public function __construct(UserManager $users, RoleManager $roles, SystemSettingsManager $systemSettings)
	{
		parent::__construct();
		$this->users = $users;
		$this->roles = $roles;
		$this->systemSettings = $systemSettings;
	}

	/**
	 * @param $presenter
	 */
	protected function configure($presenter)
	{
		$source = new NDataSource($this->users->findAll()->select('user.id, user.email, user.username, user.active, role.name AS role_name'));
		$this->setDataSource($source);

		$this->setPerPageValues([10, 20, 40]);

		$this->setDefaultOrder('user.id DESC');

		$this->addColumn('username', 'Jméno')
			->setTextFilter();
		$this->addColumn('email', 'E-mail')
			->setTextFilter();
		$this->addColumn('role_name', 'Role')
			->setTableName('role.id')
			->setSelectFilter($this->roles->findAll()->fetchPairs('id', 'name'), 'Vyberte roli');
		$this->addColumn('active', 'Aktivní')
			->setBooleanFilter()
			->setRendererx(function ($row) {
				$el = Html::el('span')->addClass('badge');
				if ( $row['active'] )
					$el->addClass('alert-success')->setText('Ano');
				else
					$el->addClass('alert-danger')->setText('Ne');

				return $el;
			});

		if ( $this->presenter->user->isAllowed('User', 'generatePassword') ) {
			$this->addButton('generatePassword', 'Zaslat nové heslo')
				->setText('Zaslat nové heslo')
				->setAjax(false)
				->setClass('btn-info btn-xs')
				->setIcon('fa fa-fw fa-key')
				->setLink(function ($row) {
					return $this->presenter->link('generatePassword!', $row['id']);
				});
		}

		if ( $this->presenter->user->isAllowed('User', 'changePassword') ) {
			$this->addButton('changePassword', 'Změnit heslo')
				->setText('Změnit heslo')
				->setClass('btn-warning btn-xs')
				->setIcon('fa fa-fw fa-lock')
				->setAjax(false)
				->setLink(function ($row) use ($presenter) {
					return $presenter->link('User:changePassword', $row['id']);
				});
		}

		if ( $this->presenter->user->isAllowed('User', 'edit') ) {
			$this->addButton('edit', 'Upravit')
				->setText('Upravit')
				->setClass('btn-primary btn-xs')
				->setIcon('fa fa-fw fa-pencil')
				->setAjax(false)
				->setLink(function ($row) use ($presenter) {
					return $presenter->link('User:edit', $row['id']);
				});
		}

		if ( $this->presenter->user->isAllowed('User', 'delete') ) {
			$this->addButton('delete', 'Smazat')
				->setText('Smazat')
				->setClass('btn-danger btn-xs')
				->setIcon('fa fa-fw fa-trash-o')
				->setLink(function ($row) {
					return $this->link('delete!', $row['id']);
				})
				->setConfirmationDialog('Určitě chcete odstranit tohoto uživatele?');

			$this->addAction('delete', 'Smazat')
				->setConfirmationDialog('Určitě chcete vybrané uživatele smazat?')
				->setCallback(function ($id) {
					return $this->handleDelete($id);
				});
		}
	}

	/**
	 * @param $id
	 */
	public function handleDelete($id)
	{
		if ( !$this->presenter->user->isAllowed('User', 'delete') ) {
			$this->flashMessage('Nemáte dostatečné oprávnění na tuto akci.', 'danger');
			$this->presenter->redirect('this');
		}

		$result = $this->users->delete($id);

		if ( !$result )
			$this->flashMessage('Vybraný uživatel neexistuje.', 'danger');
		elseif ( $result == 1 )
			$this->flashMessage('Uživatel byl úspěšně smazán.', 'success');
		else
			$this->flashMessage('Vybraní uživatelé byli úspěšně smazáni.', 'success');

		$this->presenter->redirect('this');
	}
}
