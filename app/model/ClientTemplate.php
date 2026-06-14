<?php


namespace CMS\Model;


/**
 * Class ClientTemplate
 * @package CMS\Model
 */
class ClientTemplate
{

	/**
	 * @var string
	 */
	protected $templatePath;

	/**
	 * @var mixed
	 */
	protected $templateConfig;

	/**
	 * ClientTemplate constructor.
	 * @param $templatePath
	 * @param NeonManager $neon
	 */
	public function __construct($templatePath, NeonManager $neon)
	{
		$this->templatePath = $templatePath;
		$this->templateConfig = $neon->decodeFile($templatePath . '/settings.neon');
	}

	/**
	 * @return null
	 */
	public function getMenus()
	{
		return isset($this->templateConfig['info']['menu']) ? $this->templateConfig['info']['menu'] : null;
	}
}
 