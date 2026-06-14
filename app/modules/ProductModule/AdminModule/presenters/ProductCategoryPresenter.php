<?php


namespace CMS\AdminModule\Presenters;

use CMS\AdminModule\Components\AjaxSlugGenerator;
use CMS\Model\ProductCategoryManager;
use Nifty\Form\Form as Form;
use Tracy\Debugger;

/**
 * Class ProductCategoryPresenter
 * @package CMS\AdminModule\Presenters
 */
class ProductCategoryPresenter extends SecuredPresenter
{

    /** @var  ProductCategoryManager @inject */
    public $productCategories;

    public function renderDefault()
    {
        $this->template->categories = $this->productCategories->findAll()->order('name ASC');
    }

    /**
	 * @param $id
	 */
    public function renderEdit($id)
    {
        $category = $this->productCategories->findOneBy(['id' => $id]);

        if (!$category) {
            $this->flashMessage('Tento produkt neexistuje!', 'danger');
            $this->redirect('ProductCategory:default');
        }

        $this['categoryForm']->setDefaults($category->toArray());

        $this->template->category = $category;
        $this->renderLocaleSwitcher();
    }

    public function handleDelete($id)
    {
        $category = $this->productCategories->findOneBy(['id' => $id]);

        if (!$category) {
            $this->flashMessage('Tato kategorie neexistuje.', 'danger');
            $this->redirect('default');
        }

        if ($category->related('product')->count()) {
            $this->flashMessage('Kategorii nelze odstranit, protože je přiřazena k některým produktům.', 'danger');
            $this->redirect('default');
        }

        $category->delete();
        $this->flashMessage('Kategorie byla úspěšně smazána.', 'success');
        $this->redirect('this');
    }

    /**
	 * @return Multiplier
	 */
    protected function createComponentAjaxSlugGenerator()
    {
        return new AjaxSlugGenerator($this['categoryForm']['name']->getHtmlId(), $this['categoryForm']['slug']->getHtmlId());
    }

    /**
	 * @return \CMS\AdminModule\Forms\CategoryForm
	 */
    protected function createComponentCategoryForm()
    {
        $form = new Form();

        $form->addText('name', 'Kategorie:');

        $form->addText('slug', 'Odkaz:')
            ->addRule(FORM::FILLED, 'Zadejte odkaz.');

        $form->addSubmit('send', 'Uložit');

        if ($this->action === 'default') {
            $form->onSuccess[] = $this->categoryFormSubmitted;
        } else if ($this->action === 'edit') {
            $form->onSuccess[] = $this->editCategoryFormSubmitted;
        }

        return $form;
    }

    /**
	 * @param Form $form
	 * @throws \Nette\Application\BadRequestException
	 */
    public function categoryFormSubmitted(Form $form)
    {
        $values = $form->getValues();

        $this->productCategories->createRow((array)$values);

        $this->flashMessage('Kategorie byla úspěšně vytvořena.', 'success');
        $this->redirect('ProductCategory:default');
    }

    /**
	 * @param Form $form
	 */
    public function editCategoryFormSubmitted(Form $form)
    {
        $values = $form->getValues();

        $id = $this->getParameter('id');
        $values['id'] = $id;

        $category = $this->productCategories->findOneBy(['id' => $id]);
        $category->update((array) $values);

        $this->flashMessage('Kategorie byla úspěšně upravena.', 'success');
        $this->redirect('ProductCategory:default');
    }
}
