<?php

namespace CMS\AdminModule\Presenters;

use CMS\Model\LocaleManager;
use CMS\Model\RoleManager;

/**
 * Class SecuredPresenter
 * @package CMS\AdminModule\Presenters
 */
abstract class SecuredPresenter extends BasePresenter
{

	/** @var  LocaleManager @inject */
	public $localeManager;

	/**
	 * @param null $destination
	 * @param array $args
	 * @return bool
	 */
	public function isLinkCurrent($destination = null, $args = [])
	{
		$dest = explode(" | ", $destination);

		foreach ( $dest as $d ) {
			if ( parent::isLinkCurrent($d, $args) )
				return true;
		}

		return false;
	}

	protected function startup()
	{
		if ( !$this->user->isLoggedIn() )
			$this->redirect('Login:');

		if ( $this->user->id === null ) {
			$this->user->logout();
			$this->redirect('Login:');
		}

		$name = explode(':', $this->name);
		if ( !$this->user->isAllowed($name[1], $this->action) && $this->action != 'accessDenied' ) {
			$this->flashMessage('Nemáte dostatečné oprávnění na tuto akci.', 'danger');
			$this->redirect('accessDenied');
		}

		if ( $this->user->getIdentity()->client_id != $this->context->parameters['CLIENT_ID'] )
			$this->redirect('Login:');

		parent::startup();
	}

	public function renderAccessDenied()
	{
		$this->template->setFile($this->context->parameters['COMMON_DIR'] . '/accessDenied.latte');
	}

	protected function beforeRender()
	{
		parent::beforeRender();

		$menu = [];

		if ( isset($this->context->parameters['menu']) ) {
			$menu = $this->context->parameters['menu'];

			uasort($menu, function ($a, $b) {
				return $a['order'] - $b['order'];
			});
		}

		$this->template->adminMenu = $menu;

		$this->template->locales = $this->localeManager->getLocales();
		$this->template->renderLocaleSwitcher = false;
	}

	public function handleLogout()
	{
		$this->user->logout();

		$this->flashMessage('Odhlášení proběhlo úspěšně.');
		$this->redirect('Login:');
	}

	/**
	 * @return bool
	 */
	public function isSuperadmin()
	{
		return $this->user->getIdentity()->getRoles()[0] == RoleManager::SUPERUSER_ROLE_ID;
	}

	public function renderLocaleSwitcher()
	{
		$this->template->renderLocaleSwitcher = true;
	}

}
