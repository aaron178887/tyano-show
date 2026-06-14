<?php


namespace CMS\AdminModule\Presenters;

use CMS\AdminModule\Components\AjaxSlugGenerator;
use CMS\AdminModule\Grids\CatalogueGrid;
use CMS\Model\CatalogueManager;
use CMS\Model\CatalogueSizeManager;
use Nette\Application\UI\Form;
use Nette\Application\UI\Multiplier;
use Nette\Utils\Strings;

/**
 * Class CataloguePresenter
 * @package CMS\AdminModule\Presenters
 */
class CataloguePresenter extends SecuredPresenter
{

    /** @var  CatalogueManager @inject */
	public $catalogue;

	/** @var CatalogueSizeManager @inject */
	public $catalogueSizes;

    /** @var  \CMS\AdminModule\Components\IAssignItemFactory @inject */
    public $assignItemFactory;

    /** @var  \CMS\AdminModule\Forms\ICatalogueFormFactory @inject */
    public $catalogueFormFactory;

	/** @var  \CMS\AdminModule\Components\IMultipleFileUploaderFactory @inject */
	public $multipleFileUploaderFactory;

	/** @var  \CMS\Model\SizeManager @inject */
	public $sizes;

    public function renderNew()
    {
		$this->template->sizes = $this->sizes->findAll()->fetchAssoc('id');

        $this->renderLocaleSwitcher();
    }

    /**
	 * @param $id
	 */
    public function renderEdit($id)
    {
        $article = $this->catalogue->findOneBy(['id' => $id]);

        if (!$article) {
            $this->flashMessage('Tento produkt neexistuje!', 'danger');
            $this->redirect('Catalogue:default');
        }

		$this['catalogueForm']->setDefaults($article->toArray());
		$sizes = $this->catalogueSizes->findAll()->where('catalogue_id', $article->id)->fetchPairs('size_id', 'size_id');
		$this['catalogueForm']['sizes']->setDefaultValue($sizes);

		$this->template->sizes = $this->sizes->findAll()->fetchAssoc('id');
		$this->template->catalogueImagesPath = $this->context->parameters['moduleParams']['catalogue']['imagesPath'] . '/' . $article->id;
		$this->template->cabinPath = $this->context->parameters['moduleParams']['catalogue']['cabinPath'];
		$this->template->images = $this->catalogue->getImages($article->id);
		$this->template->article = $article;

        $this->renderLocaleSwitcher();
    }

	/**
	 * @param array $images
	 */
	public function handleUpdateImagesOrder(array $images)
	{
		$res = $this->catalogue->updateImagesOrder($this->getParameter('id'), $images);

		if ( $res )
			$this->flashMessage('Obrázky byly úspěšně přesunuty.', 'success');
		else
			$this->flashMessage('Obrázky se nepodařilo přesunout.', 'danger');

		$this->redrawControl('flash');
		$this->redrawControl('catalogueForm');
		$this->redrawControl('catalogue');
	}

	/**
	 * @param $imageID
	 * @param array $description
	 */
	public function handleEditImage($imageID, array $description)
	{
		$update = [];
		foreach ( $this->localeManager->getLocales() as $locale ) {
			$columnName = $this->localeManager->getColumnNameByLocale('description', $locale);
			$update[$columnName] = $description[$locale];
		}

		$res = $this->catalogue->editImage($imageID, $update);

		if ( $res )
			$this->flashMessage('Obrázek byl úspěšně upraven.', 'success');
		else
			$this->flashMessage('Obrázek se nepodařilo upravit.', 'danger');

		$this->redrawControl('flash');
		$this->redrawControl('catalogueForm');
		$this->redrawControl('catalogue');
	}

	/**
	 * @param $imageID
	 * @param array $description
	 */
	public function handleRotateImage($imageID)
	{
		$res = $this->catalogue->rotateImage($imageID);

		if ( $res )
			$this->flashMessage('Obrázek byl úspěšně otočen.', 'success');
		else
			$this->flashMessage('Obrázek se nepodařilo otočit.', 'danger');

		$this->redrawControl('flash');
		$this->redrawControl('catalogueForm');
		$this->redrawControl('catalogue');
	}

	/**
	 * @param $imageID
	 */
	public function handleDeleteImage($imageID)
	{
		$res = $this->catalogue->deleteImage($imageID);

		if ( $res )
			$this->flashMessage('Obrázek byl úspěšně smazán.', 'success');
		else
			$this->flashMessage('Obrázek se nepodařilo smazat.', 'danger');

		$this->redrawControl('flash');
		$this->redrawControl('catalogueForm');
		$this->redrawControl('catalogue');
	}

	/**
	 * @param $productID
	 */
	public function handleDeleteCabinImage($productID)
	{
		$res = $this->catalogue->deleteCabinImage($productID);

		$this->flashMessage('Obrázek byl úspěšně smazán.', 'success');
		$this->redrawControl('flash');
	}

    /**
	 * @return Multiplier
	 */
    protected function createComponentAjaxSlugGenerator()
    {
        return new Multiplier(function ($locale) {
            $controlName = $this['catalogueForm']->getControlName('name', $locale);
            $controlSlugName = $this['catalogueForm']->getControlName('slug', $locale);

            return new AjaxSlugGenerator($this['catalogueForm'][$controlName]->getHtmlId(), $this['catalogueForm'][$controlSlugName]->getHtmlId());
        });
    }

    /**
	 * @return \CMS\AdminModule\Forms\CatalogueForm
	 */
    protected function createComponentCatalogueForm()
    {
        $form = $this->catalogueFormFactory->create();

        if ($this->action === 'new')
            $form->onSuccess[] = $this->catalogueFormSubmitted;
        else if ($this->action === 'edit')
            $form->onSuccess[] = $this->editCatalogueFormSubmitted;

        return $form;
    }

	/**
	 * @return \CMS\AdminModule\Forms\GalleryForm
	 */
	protected function createComponentMultipleFileUploader()
	{
		return $this->multipleFileUploaderFactory->create($this['catalogueForm']['images']);
	}

    /**
	 * @param Form $form
	 * @throws \Nette\Application\BadRequestException
	 */
    public function catalogueFormSubmitted(Form $form)
    {
        $values = (array) $form->getValues();

		$values['slug'] = Strings::webalize($values['slug']);

        if ($this->catalogue->findOneBy(['slug' => $values['slug']])) {
            $form->addError('Produkt s tímto odkazem již existuje.');

            return;
        }

        $images = $this['multipleFileUploader']->getFiles($form->getHttpData());

		$sizes = $values['sizes'];
		unset($values['sizes']);

		if ( $values['cabin'] && $values['cabin']->isOk() )
			$values['cabin'] = $this->catalogue->saveCabinImage($values['cabin']);
		else
			unset($values['cabin']);

		if(!$values['price_lend'])
		{
			unset($values['price_lend']);
		}

        $article = $this->catalogue->createRow($values);

		$this->catalogue->saveImages($article->id, $images);
		$this->catalogue->saveSizes($article->id, $sizes);

        $this->flashMessage('Produkt byl úspěšně vytvořen.', 'success');
        $this->redirect('Catalogue:default');
    }

    /**
	 * @param Form $form
	 */
    public function editCatalogueFormSubmitted(Form $form)
    {
        $values = (array) $form->getValues();
        $id = $this->getParameter('id');

        $values['slug'] = Strings::webalize($values['slug']);

        if ($this->catalogue->findAll()->where('id != ?', $id)->where('slug', $values['slug'])->count()) {
            $form->addError('Produkt s tímto odkazem již existuje.');

            return;
        }

		$images = $this['multipleFileUploader']->getFiles($form->getHttpData());

		$sizes = $values['sizes'];
		unset($values['sizes']);

		if ( $values['cabin'] && $values['cabin']->isOk() )
			$values['cabin'] = $this->catalogue->saveCabinImage($values['cabin']);
		else
			unset($values['cabin']);

		if(!$values['price_lend'])
		{
			unset($values['price_lend']);
		}

        $article = $this->catalogue->findOneBy(['id' => $id]);
        $article->update((array) $values);

		$this->catalogue->saveImages($article->id, $images);
		$this->catalogue->saveSizes($article->id, $sizes);

        $this->flashMessage('Produkt byl úspěšně upraven.', 'success');
        $this->redirect('Catalogue:default');
    }

    /**
	 * @return CatalogueGrid
	 */
    protected function createComponentCatalogueGrid()
    {
        return new CatalogueGrid($this->catalogue);
    }

    /**
	 * @return \CMS\AdminModule\Components\AssignItem
	 */
    protected function createComponentAssignItem()
    {
        return $this->assignItemFactory->create($this['catalogueForm']['content']->getHtmlId());
    }
}
