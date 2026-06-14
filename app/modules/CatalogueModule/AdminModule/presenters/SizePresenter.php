<?php


namespace CMS\AdminModule\Presenters;

use CMS\Model\SizeManager;
use Nifty\Form\Form as Form;

/**
 * Class SizePresenter
 * @package CMS\AdminModule\Presenters
 */
class SizePresenter extends SecuredPresenter
{

    /** @var  SizeManager @inject */
    public $sizes;

    public function renderDefault()
    {
        $this->template->sizes = $this->sizes->findAll()->order('name ASC');
    }

    /**
	 * @param $id
	 */
    public function renderEdit($id)
    {
        $size = $this->sizes->findOneBy(['id' => $id]);

        if (!$size) {
            $this->flashMessage('Tento produkt neexistuje!', 'danger');
            $this->redirect('Size:default');
        }

        $this['sizeForm']->setDefaults($size->toArray());

        $this->template->size = $size;
        $this->renderLocaleSwitcher();
    }

    public function handleDelete($sizeID)
    {
        $size = $this->sizes->findOneBy(['id' => $sizeID]);

        if (!$size) {
            $this->flashMessage('Tato velikost neexistuje.', 'danger');
            $this->redirect('default');
        }

        if ($size->related('catalogue')->count()) {
            $this->flashMessage('Velikost nelze odstranit, protože je přiřazena k některým produktům.', 'danger');
            $this->redirect('default');
        }

        $size->delete();
        $this->flashMessage('Velikost byla úspěšně smazána.', 'success');
        $this->redirect('this');
    }

    /**
	 * @return \CMS\AdminModule\Forms\SizeForm
	 */
    protected function createComponentSizeForm()
    {
        $form = new Form();

        $form->addText('name', 'Velikost:');

        $form->addCheckbox('weddingDress', 'Svatební šaty');
        $form->addCheckbox('bridesmaidDress', 'Šaty pro družičky');
        $form->addCheckbox('weddingOvercoat', 'Svrchníky nevěsty');
        $form->addCheckbox('bridesmaidOvercoat', 'Svrchníky družičky');
        $form->addCheckbox('eveningDress', 'Společenské šaty');
        $form->addCheckbox('weddingDressTailored', 'Svatební šaty na míru');

        $form->addSubmit('send', 'Uložit');

        if ($this->action === 'default') {
            $form->onSuccess[] = $this->sizeFormSubmitted;
        } else if ($this->action === 'edit') {
            $form->onSuccess[] = $this->editSizeFormSubmitted;
        }

        return $form;
    }

    /**
	 * @param Form $form
	 * @throws \Nette\Application\BadRequestException
	 */
    public function sizeFormSubmitted(Form $form)
    {
        $values = $form->getValues();

        $this->sizes->createRow((array)$values);

        $this->flashMessage('Velikost byla úspěšně vytvořena.', 'success');
        $this->redirect('Size:default');
    }

    /**
	 * @param Form $form
	 */
    public function editSizeFormSubmitted(Form $form)
    {
        $values = $form->getValues();

        $id = $this->getParameter('id');
        $values['id'] = $id;

        $size = $this->sizes->findOneBy(['id' => $id]);
        $size->update((array) $values);

        $this->flashMessage('Produkt byl úspěšně upraven.', 'success');
        $this->redirect('Size:default');
    }
}
