<?php


namespace CMS\Model;


/**
 * Class ClientModulesManager
 * @package CMS\Model
 */
class ClientModulesManager
{

	/** @var  NeonManager */
	protected $neonManager;

	/**
	 * @var string
	 */
	protected $configFile;

	/**
	 * ClientModulesManager constructor.
	 * @param NeonManager $neonManager
	 */
	public function __construct(NeonManager $neonManager)
	{
		$this->neonManager = $neonManager;
	}

	/**
	 * @param $configFile
	 */
	public function setModuleConfigFile($configFile)
	{
		$this->configFile = $configFile;
	}

	/**
	 * @return array
	 */
	public function getClientModules()
	{
		$activeModules = $this->neonManager->decodeFile($this->configFile);

		$modules = [];
		foreach($activeModules as $module)
			$modules[] = $module['name'];

		return $modules;
	}
}
