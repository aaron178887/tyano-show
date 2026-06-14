<?php


namespace CMS\AdminModule\Presenters;

use CMS\Model\BrandManager;
use Nifty\Form\Form as Form;

/**
 * Class BrandPresenter
 * @package CMS\AdminModule\Presenters
 */
class BrandPresenter extends SecuredPresenter
{

    /** @var  BrandManager @inject */
    public $brands;

    public function renderDefault()
    {
        $this->template->brands = $this->brands->findAll()->order('name ASC');
    }

    /**
	 * @param $id
	 */
    public function renderEdit($id)
    {
        $brand = $this->brands->findOneBy(['id' => $id]);

        if (!$brand) {
            $this->flashMessage('Tento produkt neexistuje!', 'danger');
            $this->redirect('Brand:default');
        }

        $this['brandForm']->setDefaults($brand->toArray());

        $this->template->brand = $brand;
        $this->renderLocaleSwitcher();
    }

    public function handleDelete($brandID)
    {
        $brand = $this->brands->findOneBy(['id' => $brandID]);

        if (!$brand) {
            $this->flashMessage('Tato značka neexistuje.', 'danger');
            $this->redirect('default');
        }

        if ($brand->related('catalogue')->count()) {
            $this->flashMessage('Značku nelze odstranit, protože je přiřazena k některým produktům.', 'danger');
            $this->redirect('default');
        }

        $brand->delete();
        $this->flashMessage('Značka byla úspěšně smazána.', 'success');
        $this->redirect('this');
    }

    /**
	 * @return \CMS\AdminModule\Forms\BrandForm
	 */
    protected function createComponentBrandForm()
    {
        $form = new Form();

        $form->addText('name', 'Značka:');

        $form->addSubmit('send', 'Uložit');

        if ($this->action === 'default') {
            $form->onSuccess[] = $this->brandFormSubmitted;
        } else if ($this->action === 'edit') {
            $form->onSuccess[] = $this->editBrandFormSubmitted;
        }

        return $form;
    }

    /**
	 * @param Form $form
	 * @throws \Nette\Application\BadRequestException
	 */
    public function brandFormSubmitted(Form $form)
    {
        $values = $form->getValues();

        $this->brands->createRow((array)$values);

        $this->flashMessage('Značka byla úspěšně vytvořena.', 'success');
        $this->redirect('Brand:default');
    }

    /**
	 * @param Form $form
	 */
    public function editBrandFormSubmitted(Form $form)
    {
        $values = $form->getValues();

        $id = $this->getParameter('id');
        $values['id'] = $id;

        $brand = $this->brands->findOneBy(['id' => $id]);
        $brand->update((array) $values);

        $this->flashMessage('Značka byla úspěšně upravena.', 'success');
        $this->redirect('Brand:default');
    }
}
