<?php


namespace CMS\AdminModule\Presenters;

use CMS\AdminModule\Components\AjaxSlugGenerator;
use CMS\AdminModule\Grids\PageGrid;
use CMS\Model\PageManager;
use CMS\Model\CategoryManager;
use Mpdf\Mpdf;
use Nette\Application\UI\Form;
use Nette\Application\UI\Multiplier;
use Nette\Database\SqlLiteral;
use Nette\Utils\DateTime;
use Nette\Utils\Strings;

/**
 * Class PagePresenter
 * @package CMS\AdminModule\Presenters
 */
class PagePresenter extends SecuredPresenter
{

	/** @var  PageManager @inject */
	public $pages;

	/** @var  CategoryManager @inject */
	public $categories;

	/** @var  \CMS\AdminModule\Components\IAssignItemFactory @inject */
	public $assignItemFactory;

	/** @var  \CMS\AdminModule\Forms\IPageFormFactory @inject */
	public $pageFormFactory;

	public function renderNew()
	{
		$this->renderLocaleSwitcher();
	}


	/**
	 * @param $id
	 */
	public function renderEdit($id)
	{
		$page = $this->pages->findOneBy(['id' => $id]);

		if ( !$page ) {
			$this->flashMessage('Tato stránka neexistuje!', 'danger');
			$this->redirect('Page:default');
		}

		$pageArray = $page->toArray();
		$pageArray['published'] = new DateTime($page['published']);
		$pageArray['published'] = $pageArray['published']->format('j.n.Y G:i');

		$this['pageForm']->setDefaults($pageArray);

		$this->template->page = $page;
		$this->renderLocaleSwitcher();
	}

	public function handleRefreshCategories()
	{
		if ( $this->isAjax() ) {
			$this->redrawControl('categories');
			$this->redrawControl('pageForm');
		}
	}

	/**
	 * @return Multiplier
	 */
	protected function createComponentAjaxSlugGenerator()
	{
		return new Multiplier(function($locale) {
			$controlName = $this['pageForm']->getControlName('name', $locale);
			$controlSlugName = $this['pageForm']->getControlName('slug', $locale);

			return new AjaxSlugGenerator($this['pageForm'][$controlName]->getHtmlId(), $this['pageForm'][$controlSlugName]->getHtmlId());
		});
	}

	/**
	 * @return \CMS\AdminModule\Forms\PageForm
	 */
	protected function createComponentPageForm()
	{
		$form = $this->pageFormFactory->create();

		if ( $this->action === 'new' )
			$form->onSuccess[] = $this->pageFormSubmitted;
		else if ( $this->action === 'edit' )
			$form->onSuccess[] = $this->editPageFormSubmitted;

		if ( !$this->user->isAllowed('Page', 'pageActive') )
			unset($form['active']);

		return $form;
	}

	/**
	 * @param Form $form
	 * @throws \Nette\Application\BadRequestException
	 */
	public function pageFormSubmitted(Form $form)
	{
		$values = $form->getValues();

		$values['slug'] = Strings::webalize($values['slug']);

		if (strlen($values['trend_id'])==0)
        {
            $values['trend_id'] = new SqlLiteral('NULL');
        }

		if ( $this->pages->findOneBy(['slug' => $values['slug']]) ) {
			$form->addError('Stránka s tímto odkazem již existuje.');

			return;
		}

		if($this->isProtectedKeyword($values['slug'])){
			$form->addError('Zadaný odkaz je rezervované klíčové slovo. Zvolte jiný odkaz.');

			return;
		}

		if ( $values['published'] )
			$values['published'] = DateTime::createFromFormat('j.n.Y G:i', $values['published']);
		else
			$values['published'] = new DateTime();

		$this->pages->createRow((array) $values);

		$this->flashMessage('Stránka byla úspěšně vytvořena.', 'success');
		$this->redirect('Page:default');
	}

	/**
	 * @param Form $form
	 */
	public function editPageFormSubmitted(Form $form)
	{
		$values = $form->getValues();


		$values['slug'] = Strings::webalize($values['slug']);

		if (strlen($values['trend_id'])==0)
        {
            $values['trend_id'] = new SqlLiteral('NULL');
        }

		$id = $this->getParameter('id');

		if ( $this->pages->findAll()->where('id != ?', $id)->where('slug', $values['slug'])->count() ) {
			$form->addError('Stránka s tímto odkazem již existuje.');

			return;
		}

		if($this->isProtectedKeyword($values['slug'])){
			$form->addError('Zadaný odkaz je rezervované klíčové slovo. Zvolte jiný odkaz.');

			return;
		}

		if ( $values['published'] )
			$values['published'] = DateTime::createFromFormat('j.n.Y G:i', $values['published']);
		else
			$values['published'] = new DateTime();

		$values['id'] = $id;

		$page = $this->pages->findOneBy(['id' => $id]);
		$page->update((array) $values);


		if($page['slug'] == 'vseobecne-obchodni-podminky')
		{
			$this->createGeneralTermsAndConditions($page['content']);
		}

		$this->flashMessage('Stránka byla úspěšně upravena.', 'success');
		$this->redirect('Page:default');
	}

	/**
	 * @param $slug
	 * @return bool
	 */
	protected function isProtectedKeyword($slug)
	{
		return in_array($slug, array_keys($this->context->parameters['frontFilterTable']));
	}

	/**
	 * @return PageGrid
	 */
	protected function createComponentPageGrid()
	{
		return new PageGrid($this->pages, $this->categories);
	}

	/**
	 * @return \CMS\AdminModule\Components\AssignItem
	 */
	protected function createComponentAssignItem()
	{
		return $this->assignItemFactory->create($this['pageForm']['content']->getHtmlId());
	}

	private function createGeneralTermsAndConditions($content)
	{
		if ($content)
		{
			$html = 
			'<html>
				<head>
					<style>	
						a {
							color: #D3A85B;
							text-decoration: underline;
						}
					</style>
				</head>
				<body>
					' . $content . '
				</body>
			</html>';

			$mpdf = new Mpdf;
			$mpdf->WriteHTML($html);

			$mpdf->Output($this->context->parameters['moduleParams']['page']['generalTermsPath'] . '/vseobecne-obchodni-podminky.pdf', 'F');
		}
	}
}
