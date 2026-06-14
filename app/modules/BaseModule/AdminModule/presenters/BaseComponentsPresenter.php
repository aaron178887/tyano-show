<?php

namespace CMS\AdminModule\Presenters;


use CMS\Model\ConfigManager;

/**
 * Class BaseComponentsPresenter
 * @package CMS\AdminModule\Presenters
 */
abstract class BaseComponentsPresenter extends SecuredPresenter
{

	/** @var ConfigManager @inject */
	public $configManager;

	/**
	 * @var string
	 */
	protected $componentName;

	protected function startup()
	{
		if ( !$this->user->isLoggedIn() )
			$this->redirect('Login:');

		if ( !$this->user->isAllowed('Components', 'default') && $this->action != 'accessDenied' ) {
			$this->flashMessage('Nemáte dostatečné oprávnění na tuto akci.', 'danger');
			$this->redirect('accessDenied');
		}

		if ( $this->user->getIdentity()->client_id != $this->context->parameters['CLIENT_ID'] )
			$this->redirect('Login:');

		BasePresenter::startup();
	}

	/**
	 * @param $input string
	 * @return mixed
	 */
	protected function escape($input)
	{
		return str_replace('%', '%%', $input);
	}

	/**
	 * @return int|mixed
	 */
	protected function getNextID()
	{
		if ( is_array($this->context->parameters['activeComponents']) )
			if ( count($this->context->parameters['activeComponents']) )
				$max = max(array_keys($this->context->parameters['activeComponents']));
			else
				$max = 0;
		else
			$max = 0;

		return $max + 1;
	}

	/**
	 * @param $component
	 * @param $id
	 */
	protected function saveComponent($component, $id)
	{
		$config = $this->configManager->getConfig();
		$config['parameters']['activeComponents'][$id] = $component;
		$this->configManager->saveConfig($config);

		$this->flashMessage("Komponenta byla úspěšně přidána.", 'success');
		$this->redirect('Components:default');
	}

	/**
	 * @param $config
	 * @param $id
	 * @return bool
	 */
	protected function componentExists($config, $id)
	{
		if ( isset($config[$id]) )
			if ( $this->context->parameters['activeComponents'][$id]['component']['name'] === $this->componentName )
				return true;

		return false;
	}

	/**
	 * @param $id
	 */
	protected function deleteActiveComponent($id)
	{
		$config = $this->configManager->getConfig();

		if ( isset($config['parameters']['activeComponents'][$id]) ) {
			unset($config['parameters']['activeComponents'][$id]);

			$this->configManager->saveConfig($config);

			$this->flashMessage('Komponenta byla úspěšně smazána.', 'success');
		} else
			$this->flashMessage('Komponenta neexistuje.', 'danger');

		$this->redirect('Components:default');
	}
}
