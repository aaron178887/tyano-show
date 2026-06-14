<?php

namespace CMS\AdminModule\Presenters;

use Nette\Application\UI\Presenter;

/**
 * @property-read \Nette\Bridges\ApplicationLatte\Template|\stdClass $template
 */
abstract class BasePresenter extends Presenter
{

	/**
	 * @return \Nette\Security\User
	 */
	public function getUser() {
		$user = parent::getUser();
		$user->getStorage()->setNamespace('admin');
		return $user;
	}

	protected function beforeRender()
	{
		parent::beforeRender();
		$name = explode(':', $this->name);
		$this->setLayout(lcfirst($name[1]) . 'Layout');
		$this->template->APP_DIR = $this->context->parameters['APP_DIR'];
		$this->template->adminAssetsFolder = $this->context->parameters['ADMIN_ASSETS_FOLDER'];
	}
}
