<?php


namespace CMS\AdminModule\Presenters;

use CMS\Model\CollectionManager;
use Nifty\Form\Form as Form;

/**
 * Class CollectionPresenter
 * @package CMS\AdminModule\Presenters
 */
class CollectionPresenter extends SecuredPresenter
{

    /** @var  CollectionManager @inject */
    public $collections;

    public function renderDefault()
    {
        $this->template->collections = $this->collections->findAll()->order('name ASC');
    }

    /**
	 * @param $id
	 */
    public function renderEdit($id)
    {
        $collection = $this->collections->findOneBy(['id' => $id]);

        if (!$collection) {
            $this->flashMessage('Tento produkt neexistuje!', 'danger');
            $this->redirect('Collection:default');
        }

        $this['collectionForm']->setDefaults($collection->toArray());

        $this->template->collection = $collection;
        $this->renderLocaleSwitcher();
    }

    public function handleDelete($collectionID)
    {
        $collection = $this->collections->findOneBy(['id' => $collectionID]);

        if (!$collection) {
            $this->flashMessage('Tato velikost neexistuje.', 'danger');
            $this->redirect('default');
        }

        if ($collection->related('catalogue')->count()) {
            $this->flashMessage('Velikost nelze odstranit, protože je přiřazena k některým produktům.', 'danger');
            $this->redirect('default');
        }

        $collection->delete();
        $this->flashMessage('Velikost byla úspěšně smazána.', 'success');
        $this->redirect('this');
    }

    /**
	 * @return \CMS\AdminModule\Forms\CollectionForm
	 */
    protected function createComponentCollectionForm()
    {
        $form = new Form();

        $form->addText('name', 'Kolekce:');

        $form->addSubmit('send', 'Uložit');

        if ($this->action === 'default') {
            $form->onSuccess[] = $this->collectionFormSubmitted;
        } else if ($this->action === 'edit') {
            $form->onSuccess[] = $this->editCollectionFormSubmitted;
        }

        return $form;
    }

    /**
	 * @param Form $form
	 * @throws \Nette\Application\BadRequestException
	 */
    public function collectionFormSubmitted(Form $form)
    {
        $values = $form->getValues();

        $this->collections->createRow((array)$values);

        $this->flashMessage('Velikost byla úspěšně vytvořena.', 'success');
        $this->redirect('Collection:default');
    }

    /**
	 * @param Form $form
	 */
    public function editCollectionFormSubmitted(Form $form)
    {
        $values = $form->getValues();

        $id = $this->getParameter('id');
        $values['id'] = $id;

        $collection = $this->collections->findOneBy(['id' => $id]);
        $collection->update((array) $values);

        $this->flashMessage('Produkt byl úspěšně upraven.', 'success');
        $this->redirect('Collection:default');
    }
}
