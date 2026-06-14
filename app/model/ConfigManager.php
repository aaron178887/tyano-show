<?php


namespace CMS\Model;


/**
 * Class ConfigManager
 * @package CMS\Model
 */
class ConfigManager
{

	/** @var NeonManager  */
	protected $neonManager;

	/** @var  string */
	protected $configFile;

	/** @var  string */
	protected $configCacheDir;

	/**
	 * ConfigManager constructor.
	 * @param NeonManager $neonManager
	 */
	public function __construct(NeonManager $neonManager)
	{
		$this->neonManager = $neonManager;
	}

	/**
	 * @param $file
	 */
	public function setConfigFile($file)
	{
		$this->configFile = $file;
	}

	/**
	 * @param $configCacheDir
	 */
	public function setConfigCacheDir($configCacheDir)
	{
		$this->configCacheDir = $configCacheDir;
	}

	/**
	 * @return mixed
	 */
	public function getConfig()
	{
		return $this->neonManager->decodeFile($this->configFile);
	}

	/**
	 * @param $config
	 * @return int
	 */
	public function saveConfig($config)
	{
		$config = $this->neonManager->encode($config);
		$ret = file_put_contents('nette.safe://' . $this->configFile, $config);
		$this->rebuildConfiguratorCache();

		return $ret;
	}

	/**
	 * @return bool
	 */
	public function rebuildConfiguratorCache()
	{
		$dir = @opendir($this->configCacheDir);

		while ( $file = @readdir($dir) ) {
			if ( ($file == '.') || ($file == '..') )
				continue;

			@unlink($this->configCacheDir . '/' . $file);
		}

		@closedir($dir);

		return @rmdir($this->configCacheDir);
	}
}
