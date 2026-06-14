<?php

namespace CMS\Model;


use Nette\Caching\Cache;
use Nette\Caching\IStorage;

/**
 * Class AuthorizatorFactory
 * @package CMS\Model
 */
class AuthorizatorFactory
{

	/**
	 * @var Cache
	 */
	protected $cache;

	/**
	 * AuthorizatorFactory constructor.
	 * @param IStorage $storage
	 */
	public function __construct(IStorage $storage)
	{
		$this->cache = new Cache($storage, 'authorizator');
	}

	/**
	 * @param ResourceManager $resources
	 * @param RoleManager $roles
	 * @param ClientID $clientID
	 * @return Authorizator
	 */
	public function create(ResourceManager $resources, RoleManager $roles, ClientID $clientID)
	{
		$authorizator = $this->cache->load('authorizator');

		if ( $authorizator === null ) {
			$authorizator = new Authorizator($resources, $roles, $clientID);
			$this->cache->save('authorizator', $authorizator, [
				Cache::TAGS => ["authorizator"],
			]);
		}

		return $authorizator;
	}
}
