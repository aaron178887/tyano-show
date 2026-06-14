<?php

namespace CMS\Model;

use Tracy\Debugger;

/**
 * Class SystemSettingsManager
 * @package CMS\Model
 */
class SystemSettingsManager
{

	/** @var ConfigManager */
	protected $configManager;

	/** @var mixed */
	protected $config;

	/**
	 * EshopSettingsManager constructor.
	 * @param ConfigManager $configManager
	 */
	public function __construct(ConfigManager $configManager)
	{
		$this->configManager = $configManager;
		$this->config = $this->configManager->getConfig();
	}


	/**
	 * @return array|null
	 */
	public function getAdminSender() {

		if ( isset($this->config['parameters']['adminSender']['email']) )
			return $this->config['parameters']['adminSender']['email'];

		return null;

	}


	/**
	 * @return array|null
	 */
	public function getAdminMails()
	{
		if ( isset($this->config['parameters']['settings']['email']) )
			return explode(';', $this->config['parameters']['settings']['email']);

		return null;
	}

	/**
	 * @return null
	 */
	public function getAdminMail()
	{
		$mails = $this->getAdminMails();

		if ( count($mails) )
			return $mails[0];

		return null;
	}
}
