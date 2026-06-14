<?php


namespace CMS\AdminModule\Presenters;


use Nette\Caching\Cache;

/**
 * Class UserModulePresenter
 * @package CMS\AdminModule\Presenters
 */
abstract class UserModulePresenter extends SecuredPresenter
{

	public function startup()
	{
		$cache = new Cache($this->context->getByType('Nette\Caching\IStorage'), 'authorizator');

		$cache->clean([
			Cache::TAGS => ["authorizator"],
		]);

		parent::startup();
	}
}
