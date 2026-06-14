<?php

namespace CMS\AdminModule\Grids;


use CMS\Model\RoleManager;
use NiftyGrid\DataSource\NDataSource;
use NiftyGrid\Grid;

/**
 * Class RoleGrid
 * @package CMS\AdminModule\Grids
 */
class RoleGrid extends Grid
{

	/** @var RoleManager */
	protected $roles;

	/**
	 * @param \CMS\Model\RoleManager $roles
	 */
	public function __construct(RoleManager $roles)
	{
		parent::__construct();
		$this->roles = $roles;
	}

	/**
	 * @param $presenter
	 */
	protected function configure($presenter)
	{
		$source = new NDataSource($this->roles->findAll()->select('role.id, role.name, COUNT(DISTINCT(:user.id)) AS user_count')->group('role.id'));
		$this->setDataSource($source);

		$this->setPerPageValues([10, 20, 40]);

		$this->setDefaultOrder('role.id DESC');

		$this->addColumn('name', 'Název')
			->setTextFilter();

		$this->addColumn('user_count', 'Počet uživatelů v roli');

		if ( $this->presenter->user->isAllowed('Role', 'edit') ){
			$this->addButton('edit', 'Upravit')
				->setText('Upravit')
				->setClass('btn-primary btn-xs')
				->setIcon('fa fa-fw fa-pencil')
				->setAjax(false)
				->setLink(function ($row) use ($presenter) {
					return $presenter->link('Role:edit', $row['id']);
				});
		}

		if ( $this->presenter->user->isAllowed('Role', 'delete') ){
			$this->addButton('delete', 'Smazat')
				->setText('Smazat')
				->setClass('btn-danger btn-xs')
				->setIcon('fa fa-fw fa-trash-o')
				->setLink(function ($row) {
					return $this->link('delete!', $row['id']);
				})
				->setConfirmationDialog('Určitě chcete odstranit tuto roli?');

			$this->addAction('delete', 'Smazat')
				->setConfirmationDialog('Určitě chcete vybrané role smazat?')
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
		if ( !$this->presenter->user->isAllowed('Role', 'delete') ){
			$this->flashMessage('Nemáte dostatečné oprávnění na tuto akci.', 'danger');
			$this->presenter->redirect('this');
		}

		$result = $this->roles->delete($id);

		if ( !$result )
			$this->flashMessage('Vybraná role neexistuje.', 'danger');
		elseif ($result == -1)
			$this->flashMessage('Tato role nelze smazat, protože se v ní nachází uživatelé.', 'danger');
		elseif ( $result == 1 )
			$this->flashMessage('Role byla úspěšně smazána.', 'success');
		else
			$this->flashMessage('Vybrané role byly úspěšně smazány.', 'success');

		$this->presenter->redirect('this');
	}
}
