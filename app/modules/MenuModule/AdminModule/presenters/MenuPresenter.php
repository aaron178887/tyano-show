<?php


namespace CMS\AdminModule\Presenters;

use CMS\AdminModule\Forms\MenuForm;
use CMS\AdminModule\MenuAssignable;
use CMS\Model\MenuManager;
use Nette\Application\UI\Form;
use Nette\Caching\Cache;
use Nette\Utils\Validators;
use CMS\Model\ConfigManager;
use CMS\Model\ClientTemplate;

/**
 * Class MenuPresenter
 * @package CMS\AdminModule\Presenters
 */
class MenuPresenter extends SecuredPresenter
{

	/** @var  MenuManager @inject */
	public $menu;

	/** @var  \CMS\AdminModule\Forms\IMenuFormFactory @inject */
	public $menuFormFactory;

	/** @var ConfigManager @inject */
	public $configManager;

	/** @var  ClientTemplate @inject */
	public $clientTemplate;

	/**
	 * @var
	 */
	public $menuAssignableModules;

	public function startup()
	{
		parent::startup();

		$this->menuAssignableModules = $this->context->parameters['menuAssignable'];

		$cache = new Cache($this->context->getByType('Nette\Caching\IStorage'), MenuManager::CACHE_KEY);

		$cache->clean([
			Cache::TAGS => [MenuManager::CACHE_KEY],
		]);
	}

	public function renderDefault()
	{
		$this->template->menuSections = [];
		$this->template->menuSections[0]['menu'] = $this->menu->buildArrayTree();
		$this->template->menuSections[0]['label'] = 'Hlavní menu';

		$menuSections = $this->clientTemplate->getMenus();
		if ( !count($menuSections) )
			return;

		foreach ( $menuSections as $section => $menu ) {
			$this->template->menuSections[$section]['menu'] = $this->menu->buildArrayTree($section);
			$this->template->menuSections[$section]['label'] = $menu['label'];
			if ( isset($menu['maxDepth']) )
				$this->template->menuSections[$section]['maxDepth'] = $menu['maxDepth'];
		}
	}

	public function actionNew()
	{
		$menuSections = $this->clientTemplate->getMenus();

		if ( !count($menuSections) )
			return;

		$items = [];
		$items[0] = 'Hlavní menu';
		foreach ( $menuSections as $section => $menu )
			$items[$section] = $menu['label'];

		$this['menuForm']->addSelect('section', 'Menu:', $items);
	}

	public function renderNew()
	{
		$this->renderLocaleSwitcher();
	}

	/**
	 * @param $id
	 */
	public function actionEdit($id)
	{
		$menuItem = $this->menu->findOneBy(['id' => $id]);

		if ( !$menuItem ) {
			$this->flashMessage('Tato položka v menu neexistuje!', 'danger');
			$this->redirect('Menu:default');
		}

		$url = $menuItem->url ? $menuItem->url : 'http://';

		$defaultValues = [];

		foreach ( $this->localeManager->getLocales() as $locale ) {
			$name = $this['menuForm']->getControlName('name', $locale);
			$defaultValues[$name] = $menuItem->$name;
		}

		$defaultValues['url'] = $url;
		$defaultValues['active'] = $menuItem->active;

		$this['menuForm']->setDefaults($defaultValues);

		if ( $menuItem->module )
			$this['menuAssignable']->setSelected($menuItem->module);
		if ( $menuItem->item_id )
			$this['menuAssignable']->setSelectedItem($menuItem->item_id);

		$this->template->menuItem = $menuItem;
	}

	/**
	 * @param $id
	 */
	public function renderEdit($id)
	{
		$this->renderLocaleSwitcher();
	}

	public function actionMainpage()
	{
		unset($this['menuForm']['name']);

		$this['menuAssignable']->renderLinks = false;

		if ( isset($this->context->parameters['mainPage']) ) {
			$mainPage = $this->context->parameters['mainPage'];

			if ( isset($mainPage['module']) ) {
				$this['menuAssignable']->setSelected($mainPage['module']);
				if ( isset($mainPage['item_id']) )
					$this['menuAssignable']->setSelectedItem($mainPage['item_id']);
			}
		}
	}

	/**
	 * @param array $values
	 * @param int $section
	 */
	public function handleReorder(array $values, $section = 0)
	{
		if ( $this->isAjax() ) {
			if ( !$this->presenter->user->isAllowed('Menu', 'reorder') ) {
				$this->flashMessage('Nemáte dostatečné oprávnění na tuto akci.', 'danger');
				$this->redrawControl('flash');
				$this->redrawControl('menu');

				return;
			}

			$this->menu->updateMenu($values, null, 1, $section);

			$this->redrawControl('menu');
			$this->flashMessage('Pořadí položek v menu bylo úspěšně upraveno.', 'success');
			$this->redrawControl('flash');
		}
	}

	/**
	 * @param $id
	 */
	public function handleDelete($id)
	{
		if ( !$this->presenter->user->isAllowed('Menu', 'delete') ) {
			$this->flashMessage('Nemáte dostatečné oprávnění na tuto akci.', 'danger');
			$this->redrawControl('flash');
			$this->redrawControl('menu');

			return;
		}

		$result = $this->menu->delete($id);

		if ( $result )
			$this->flashMessage('Položka byla úspěšně smazána.', 'success');
		else
			$this->flashMessage('Položku se nepodařilo smazat', 'danger');

		$this->redrawControl('menu');
		$this->redrawControl('flash');
	}

	/**
	 * @return MenuForm
	 */
	protected function createComponentMenuForm()
	{
		$form = $this->menuFormFactory->create();

		if ( $this->action === 'new' )
			$form->onSuccess[] = $this->menuFormSubmitted;
		else if ( $this->action === 'edit' )
			$form->onSuccess[] = $this->editMenuFormSubmitted;
		else if ( $this->action === 'mainpage' )
			$form->onSuccess[] = $this->mainpageFormSubmitted;

		return $form;
	}

	/**
	 * @param Form $form
	 * @throws \Nette\Application\BadRequestException
	 */
	public function menuFormSubmitted(Form $form)
	{
		$values = $form->getHttpData();
		unset($values['send']);
		unset($values['_do']);

		if ( $values['module'] == 'emptyLink' ) {
			$values['url'] = null;
			$values['item_id'] = null;
		}

		if ( $this->menuAssignableModules[$values['module']]['isSelect'] )
			$values['url'] = null;
		else
			$values['item_id'] = null;

		if ( !isset($values['item_id']) )
			$values['item_id'] = null;

		$this->checkModuleValidity($values['module'], $values['item_id'], $values['url']);

		$max = $this->menu->findAll()->select('order')->order('order DESC')->limit(1)->fetch();

		if ( !$max )
			$max = 0;
		else
			$max = $max->order;

		$max++;

		$values['parent_id'] = null;
		$values['order'] = $max;
		$values['active'] = isset($values['active']);

		$this->menu->createRow($values);

		$this->flashMessage('Položka v menu byla úspěšně vytvořena.', 'success');
		$this->redirect('Menu:default');
	}

	/**
	 * @param Form $form
	 */
	public function editMenuFormSubmitted(Form $form)
	{
		$values = $form->getHttpData();
		unset($values['send']);
		unset($values['_do']);

		if ( $values['module'] == 'emptyLink' ) {
			$values['url'] = null;
			$values['item_id'] = null;
		}

		if ( $this->menuAssignableModules[$values['module']]['isSelect'] )
			$values['url'] = null;
		else
			$values['item_id'] = null;

		if ( !isset($values['item_id']) )
			$values['item_id'] = null;

		$this->checkModuleValidity($values['module'], $values['item_id'], $values['url']);

		$values['active'] = isset($values['active']);
		$this->menu->findAll()->where('id', $this->getParameter('id'))->update($values);

		$this->flashMessage('Položka v menu byla úspěšně upravena.', 'success');
		$this->redirect('Menu:default');
	}

	/**
	 * @param Form $form
	 */
	public function mainpageFormSubmitted(Form $form)
	{
		$values = $form->getHttpData();

		if ( $values['module'] == 'emptyLink' || $values['module'] == 'link' ) {
			$form->addError('Hlavní stránka nemůže být odkaz nebo prázdný odkaz.');

			return;
		}

		if ( !isset($values['item_id']) )
			$values['item_id'] = null;

		$values['url'] = null;

		$this->checkModuleValidity($values['module'], $values['item_id'], $values['url']);

		$menuItemService = $this->context->getByType($this->menuAssignableModules[$values['module']]['class']);

		$baseLink = $menuItemService->getBaseLink();
		$baseLink = explode(':', $baseLink);
		$linkParam = $menuItemService->getLinkParam($values['item_id']);

		$config = $this->configManager->getConfig();

		$config['parameters']['mainPage'] = [];
		$config['parameters']['mainPage']['module'] = $values['module'];
		$config['parameters']['mainPage']['item_id'] = $values['item_id'];
		$config['parameters']['mainPage']['presenter'] = $baseLink[0];
		$config['parameters']['mainPage']['action'] = $baseLink[1];
		$config['parameters']['mainPage']['id'] = $linkParam;

		$this->configManager->saveConfig($config);

		$this->flashMessage('Hlavní stránka byla úspěšně nastavena.', 'success');
		$this->redirect('Menu:mainpage');
	}

	/**
	 * @param $module
	 * @param $item_id
	 * @param $url
	 * @return bool
	 */
	protected function checkModuleValidity($module, $item_id, $url)
	{

		$modules = $this->menuAssignableModules;

		if ( !$modules[$module]['isSelect'] ) {
			if ( $module == 'emptyLink' )
				return true;
			else {
				if ( !Validators::isUrl($url) ) {
					$this->flashMessage('Zadejte odkaz v platném tvaru.', 'danger');
					$this->redirect('this');
				}

				return true;
			}
		}

		if ( !in_array($module, array_keys($modules)) ) {
			$this->flashMessage('Nastala neočekávaná chyba. Prosím opakujte akci.');
			$this->redirect('this');
		} else if ( !$this->context->getByType($modules[$module]['class'])->checkItemExistence($item_id) ) {
			$this->flashMessage('Vyberte položku.', 'danger');
			$this->redirect('this');
		}
	}

	/**
	 * @return MenuAssignable
	 */
	protected function createComponentMenuAssignable()
	{
		$menuAssignable = new MenuAssignable($this->menuAssignableModules);

		return $menuAssignable;
	}

}
