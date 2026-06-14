<?php


namespace CMS\Model;


/**
 * Class PermissionManager
 * @package CMS\Model
 */
class PermissionManager extends BaseManager
{

	/**
	 * @var string
	 */
	protected $tableName = 'permission';

	/**
	 * @param array $permissions
	 * @return bool
	 */
	public function save(array $permissions)
	{
		try {
			$this->getConnection()->beginTransaction();

			$this->findAll()->delete();

			$this->createMultipleRows($permissions);

			$this->getConnection()->commit();

			return true;

		} catch ( \PDOException $e ) {
			$this->getConnection()->rollBack();

			return false;
		}
	}
}
