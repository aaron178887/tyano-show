<?php


namespace CMS\AdminModule\Presenters;


use CMS\Model\SettingsManager;
use CMS\AdminModule\Forms\SettingsForm;
use CMS\Model\ConfigManager;

/**
 * Class SettingsPresenter
 * @package CMS\AdminModule\Presenters
 */
class SettingsPresenter extends SecuredPresenter
{

	/** @var ConfigManager @inject */
	public $configManager;

	public function actionDefault()
	{
		$settings = $this->context->parameters['settings'];
		$this['settingsForm']->setDefaults($settings);
	}

	public function renderDefault()
	{
		$this['settingsForm']->setBootstrapRenderer();
	}

	/**
	 * @return SettingsForm
	 */
	protected function createComponentSettingsForm()
	{
		$form = new SettingsForm();
		$form->onSuccess[] = $this->settingsFormSubmitted;

		return $form;
	}

	/**
	 * @param $form
	 */
	public function settingsFormSubmitted($form)
	{
		$values = (array) $form->getValues();

		$config = $this->configManager->getConfig();
		$config['parameters']['settings'] = [];

		foreach ( $values as $key => $value )
			$config['parameters']['settings'][$key] = $value;

		$this->configManager->saveConfig($config);

		$this->flashMessage('Nastavení bylo uloženo.', 'success');
		$this->redirect('this');
	}
}
