<?php


namespace CMS\AdminModule\Presenters;

use CMS\Model\ResourceManager;
use CMS\Model\PermissionManager;
use CMS\Model\ClientModulesManager;
use CMS\Model\RoleManager;
use CMS\Model\ClientID;
use Nifty\Form\Form;

/**
 * Class PermissionPresenter
 * @package CMS\AdminModule\Presenters
 */
class PermissionPresenter extends UserModulePresenter
{

	/** @var  ResourceManager @inject */
	public $resources;

	/** @var PermissionManager @inject */
	public $permissions;

	/** @var  ClientModulesManager @inject */
	public $clientModules;

	/** @var  RoleManager @inject */
	public $roles;

	/** @var  ClientID @inject */
	public $clientID;

	public function actionDefault()
	{
		$activeModules = $this->clientModules->getClientModules();
		$resources = $this->resources->findAllRaw()->where('module IN ?', $activeModules);

		foreach ( $resources as $id => $resource ) {
			$rows[$id]['Presenter'] = $resource->presenter_alias;
			$rows[$id]['Action'] = $resource->action_alias;
			foreach ( $resource->related('permission')->where('client_id = ?', $this->clientID->getID()) as $permission )
				$rows[$id]['roles'][$permission->role_id] = $permission->allowed;
		}


		$roles = $this->roles->findAll();
		$columns = [];

		foreach ( $roles as $role )
			$columns[] = $role->name;

		foreach ( $rows as $rowID => $row )
			foreach ( $roles as $role ){
				$this['aclForm']->addCheckbox($rowID . '_' . $role->id);
				if(isset($row['roles'][$role->id]))
					$this['aclForm'][$rowID . '_' . $role->id]->setDefaultValue($row['roles'][$role->id]);
				else
					$rows[$rowID]['roles'][$role->id] = 0;
			}

		$this->template->columns = $columns;
		$this->template->rows = $rows;
	}

	/**
	 * @return Form
	 */
	public function createComponentAclForm()
	{
		$form = new Form();
		$form->addSubmit('send', 'Uložit')
			->getControlPrototype()
			->class('btn btn-primary btn-lg pull-right');

		$form->onSuccess[] = $this->aclFormSubmitted;

		return $form;
	}

	/**
	 * @param $form
	 */
	public function aclFormSubmitted($form)
	{
		if ( !$this->presenter->user->isAllowed('Permission', 'edit') ){
			$this->flashMessage('Nemáte dostatečné oprávnění na tuto akci.', 'danger');
			$this->redirect('this');
		}

		$values = (array) $form->getValues();

		$permissions = [];
		$id = 0;

		foreach ( $values as $key => $value ) {
			$tmp = explode('_', $key);
			$permissions[$id]['resource_id'] = $tmp[0];
			$permissions[$id]['role_id'] = $tmp[1];
			$permissions[$id]['allowed'] = $value;

			$id++;
		}

		$res = $this->permissions->save($permissions);

		if($res){
			$this->flashMessage('Oprávnění bylo úspěšně upraveno.', 'success');
			$this->redirect('this');
		}
		else{
			$this->flashMessage('Oprávnění se nepodařilo upravit. Zkuste to znovu.', 'danger');
		}
	}
}
