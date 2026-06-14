<?php


namespace CMS\AdminModule\Presenters;


use CMS\AdminModule\Components\AjaxSlugGenerator;
use CMS\AdminModule\Grids\CategoryGrid;
use CMS\Model\CategoryManager;
use Nette\Application\UI\Form;
use Nette\Application\UI\Multiplier;
use Nette\Utils\Strings;

/**
 * Class CategoryPresenter
 * @package CMS\AdminModule\Presenters
 */
class CategoryPresenter extends SecuredPresenter
{

	/** @var CategoryManager @inject */
	public $categories;

	/** @var  \CMS\AdminModule\Forms\ICategoryFormFactory @inject */
	public $categoryFormFactory;

	public function renderNew()
	{
		$this->renderLocaleSwitcher();
	}

	/**
	 * @param $id
	 */
	public function renderEdit($id)
	{
		$category = $this->categories->findOneBy(['id' => $id]);

		if ( !$category ) {
			$this->flashMessage('Tato kategorie neexistuje!', 'danger');
			$this->redirect('Category:default');
		}

		$this['categoryForm']->setDefaults($category->toArray());

		$this->template->category = $category;
		$this->renderLocaleSwitcher();
	}

	/**
	 * @return Multiplier
	 */
	protected function createComponentAjaxSlugGenerator()
	{
		return new Multiplier(function ($locale) {
			$controlName = $this['categoryForm']->getControlName('name', $locale);
			$controlSlugName = $this['categoryForm']->getControlName('slug', $locale);

			return new AjaxSlugGenerator($this['categoryForm'][$controlName]->getHtmlId(), $this['categoryForm'][$controlSlugName]->getHtmlId());
		});
	}

	/**
	 * @return \CMS\AdminModule\Forms\CategoryForm
	 */
	protected function createComponentCategoryForm()
	{
		$form = $this->categoryFormFactory->create();

		if ( $this->action === 'new' )
			$form->onSuccess[] = $this->categoryFormSubmitted;
		else if ( $this->action === 'edit' )
			$form->onSuccess[] = $this->editCategoryFormSubmitted;

		return $form;
	}

	/**
	 * @param Form $form
	 * @throws \Nette\Application\BadRequestException
	 */
	public function categoryFormSubmitted(Form $form)
	{
		$values = $form->getValues();

		$values['slug'] = Strings::webalize($values['slug']);

		if ( $this->categories->findOneBy(['slug' => $values['slug']]) ) {
			$form->addError('Kategorie s tímto odkazem již existuje.');

			return;
		}

		$this->categories->createRow((array) $values);

		$this->flashMessage('Kategorie byla úspěšně vytvořena.', 'success');
		$this->redirect('Category:default');
	}

	/**
	 * @param Form $form
	 */
	public function editCategoryFormSubmitted(Form $form)
	{
		$values = $form->getValues();

		$values['slug'] = Strings::webalize($values['slug']);

		$id = $this->getParameter('id');

		if ( $this->categories->findAll()->where('id != ?', $id)->where('slug', $values['slug'])->count() ) {
			$form->addError('Kategorie s tímto odkazem již existuje.');

			return;
		}

		$values['id'] = $id;

        $category = $this->categories->findOneBy(['id' => $id]);
        $category->update((array) $values);

		$this->flashMessage('Kategorie byla úspěšně upravena.', 'success');
		$this->redirect('Category:default');
	}

	/**
	 * @return CategoryGrid
	 */
	protected function createComponentCategoryGrid()
	{
		return new CategoryGrid($this->categories);
	}
}
