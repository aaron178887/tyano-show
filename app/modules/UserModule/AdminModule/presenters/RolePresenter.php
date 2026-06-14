<?php


namespace CMS\AdminModule\Presenters;

use CMS\AdminModule\Forms\RoleForm;
use CMS\AdminModule\Grids\RoleGrid;
use CMS\Model\RoleManager;

/**
 * Class RolePresenter
 * @package CMS\AdminModule\Presenters
 */
class RolePresenter extends UserModulePresenter
{

	/** @var  RoleManager @inject */
	public $roles;

	/**
	 * @param $id
	 */
	public function actionEdit($id)
	{
		$role = $this->roles->findOneBy(['id' => $id]);

		if(!$role){
			$this->flashMessage('Tato role neexistuje!', 'danger');
			$this->redirect('Role:default');
		}

		$this['roleForm']->setDefaults($role);

		$this->template->role = $role;
	}

	/**
	 * @return RoleForm
	 */
	protected function createComponentRoleForm()
	{
		$form = new RoleForm();
		if ( $this->action === 'new' )
			$form->onSuccess[] = $this->roleFormSubmitted;
		else if ( $this->action === 'edit' )
			$form->onSuccess[] = $this->editRoleFormSubmitted;

		return $form;
	}

	/**
	 * @param $form
	 */
	public function roleFormSubmitted($form)
	{
		$values = (array) $form->getValues();

		if ( $this->roles->findOneBy(['name' => $values['name']]) ) {
			$form->addError('Role s tímto názvem již existuje.');

			return;
		}

		$this->roles->createRole($values);

		$this->flashMessage('Role byla úspěšně vytvořena.', 'success');
		$this->redirect('Role:default');
	}

	/**
	 * @param $form
	 */
	public function editRoleFormSubmitted($form)
	{
		$values = (array) $form->getValues();

		$id = $this->getParameter('id');

		if ( $this->roles->findAll()->where('id != ?', $id)->where('name', $values['name'])->count() ) {
			$form->addError('Role s tímto názvem již existuje.');

			return;
		}

		$values['id'] = $id;

        $role = $this->roles->findOneBy(['id' => $id]);
        $role->update((array) $values);

		$this->flashMessage('Role byla úspěšně upravena.', 'success');
		$this->redirect('Role:default');
	}

	/**
	 * @return RoleGrid
	 */
	protected function createComponentRoleGrid()
	{
		return new RoleGrid($this->roles);
	}
}
