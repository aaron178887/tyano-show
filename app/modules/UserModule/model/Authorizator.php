<?php

namespace CMS\Model;

use Nette\Security\Permission;

/**
 * Class Authorizator
 * @package CMS\Model
 */
class Authorizator extends Permission
{

	/**
	 * Authorizator constructor.
	 * @param ResourceManager $resources
	 * @param RoleManager $roles
	 * @param ClientID $clientID
	 */
	public function __construct(ResourceManager $resources, RoleManager $roles, ClientID $clientID)
	{
		$arrayResources = [];

		foreach ( $roles->findAll()->select('id') as $role )
			$this->addRole((string) $role->id);

		$this->addRole(RoleManager::SUPERUSER_ROLE_ID);

		foreach ( $resources->findAllRaw()->order("module, presenter, action") as $resource ) {
			if ( !in_array($resource->presenter, $arrayResources) ) {
				$arrayResources[] = $resource->presenter;
				$this->addResource($resource->presenter);
			}
			foreach ( $resource->related("permission")->where('client_id = ?', $clientID->getID()) as $permission ) {
				if ( $permission->allowed )
					$this->allow((string) $permission->role_id, $resource->presenter, $resource->action);
				else
					$this->deny((string) $permission->role_id, $resource->presenter, $resource->action);
			}

			$this->allow(RoleManager::SUPERUSER_ROLE_ID, $resource->presenter, $resource->action);
		}
	}
}
