<?php


namespace CMS\Model;


/**
 * Class RoleManager
 * @package CMS\Model
 */
class RoleManager extends BaseManager
{

	/**
	 * @var string
	 */
	protected $tableName = 'role';

	/**
	 * Superuser role ID
	 */
	const SUPERUSER_ROLE_ID = '-1';

	/**
	 * @var PermissionManager
	 */
	protected $permissions;

	/**
	 * @var ResourceManager
	 */
	protected $resources;

	/**
	 * @var ClientModulesManager
	 */
	protected $clientModules;

	/**
	 * @param PermissionManager $permissions
	 */
	public function setPermissions(PermissionManager $permissions)
	{
		$this->permissions = $permissions;
	}

	/**
	 * @param ResourceManager $resources
	 */
	public function setResources(ResourceManager $resources)
	{
		$this->resources = $resources;
	}

	/**
	 * @param ClientModulesManager $clientModules
	 */
	public function setClientModules(ClientModulesManager $clientModules)
	{
		$this->clientModules = $clientModules;
	}

	/**
	 * @param $values
	 * @return bool|\Nette\Database\Table\ActiveRow
	 * @throws \Nette\Application\BadRequestException
	 */
	public function createRole($values)
	{
		try {
			$this->getConnection()->beginTransaction();

			$role = $this->createRow($values);

			$activeModules = $this->clientModules->getClientModules();

			$resources = $this->resources->findAllRaw()->where('module IN ?', $activeModules);
			$insert = [];

			foreach ( $resources as $resource )
				$insert[] = [
					'resource_id' => $resource->id,
					'role_id'     => $role->id,
					'allowed'     => false,
				];

			$this->permissions->createMultipleRows($insert);

			$this->getConnection()->commit();

			return $role;

		} catch ( \PDOException $e ) {
			$this->getConnection()->rollBack();

			return false;
		}
	}

	/**
	 * @param $id
	 * @return bool|int|mixed|\Nette\Database\Table\IRow
	 */
	public function delete($id)
	{
		$count = $this->findAll()->select('COUNT(DISTINCT(:user.id)) AS user_count')->where('role.id', $id)->fetch();

		if($count->user_count)
			return -1;

		try{
			$this->getConnection()->beginTransaction();

			$count = $this->findAll()->where('id', $id)->count('*');

			$this->permissions->findAll()->where('role_id', $id)->delete();
			$this->findAll()->where('id', $id)->delete();

			$this->getConnection()->commit();
			return $count;

		}catch(\PDOException $e){
			$this->getConnection()->rollBack();
		}
	}
}
