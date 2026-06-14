<?php


namespace CMS\AdminModule\Presenters;

use CMS\AdminModule\Grids\CalendarProductGrid;
use CMS\Model\CalendarProductManager;
use Nette\Application\UI\Form;
use Nette\Application\UI\Multiplier;
use Nette\Utils\DateTime;
use Nette\Utils\Strings;
use Tracy\Debugger;

/**
 * Class CalendarProductPresenter
 * @package CMS\AdminModule\Presenters
 */
class CalendarProductPresenter extends SecuredPresenter
{

    /** @var  CalendarProductManager @inject */
    public $products;

    /** @var  \CMS\AdminModule\Components\IAssignItemFactory @inject */
    public $assignItemFactory;

    /** @var  \CMS\AdminModule\Forms\ICalendarProductFormFactory @inject */
    public $productFormFactory;

	/** @var  \CMS\AdminModule\Components\IMultipleFileUploaderFactory @inject */
	public $multipleFileUploaderFactory;

    public function renderNew()
    {
        $this->renderLocaleSwitcher();
    }

    /**
	 * @param $id
	 */
    public function renderEdit($id)
    {
        $article = $this->products->findOneBy(['id' => $id]);

        if (!$article) {
            $this->flashMessage('Tento produkt neexistuje!', 'danger');
            $this->redirect('CalendarProduct:default');
        }

        $this['calendarProductForm']->setDefaults($article->toArray());

        $this->template->productImagesPath = $this->context->parameters['moduleParams']['calendarProduct']['imagesPath'] . '/' . $article->id;
		$this->template->images = $this->products->getImages($article->id);
        $this->template->article = $article;
        $this->renderLocaleSwitcher();
    }

	/**
	 * @param array $images
	 */
	public function handleUpdateImagesOrder(array $images)
	{
		$res = $this->products->updateImagesOrder($this->getParameter('id'), $images);

		if ( $res )
			$this->flashMessage('Obrázky byly úspěšně přesunuty.', 'success');
		else
			$this->flashMessage('Obrázky se nepodařilo přesunout.', 'danger');

		$this->redrawControl('flash');
		$this->redrawControl('productForm');
		$this->redrawControl('product');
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

		$res = $this->products->editImage($imageID, $update);

		if ( $res )
			$this->flashMessage('Obrázek byl úspěšně upraven.', 'success');
		else
			$this->flashMessage('Obrázek se nepodařilo upravit.', 'danger');

		$this->redrawControl('flash');
		$this->redrawControl('productForm');
		$this->redrawControl('product');
	}

	/**
	 * @param $imageID
	 * @param array $description
	 */
	public function handleRotateImage($imageID)
	{
		$res = $this->products->rotateImage($imageID);

		if ( $res )
			$this->flashMessage('Obrázek byl úspěšně otočen.', 'success');
		else
			$this->flashMessage('Obrázek se nepodařilo otočit.', 'danger');

		$this->redrawControl('flash');
		$this->redrawControl('productForm');
		$this->redrawControl('product');
	}

	/**
	 * @param $imageID
	 */
	public function handleDeleteImage($imageID)
	{
		$res = $this->products->deleteImage($imageID);

		if ( $res )
			$this->flashMessage('Obrázek byl úspěšně smazán.', 'success');
		else
			$this->flashMessage('Obrázek se nepodařilo smazat.', 'danger');

		$this->redrawControl('flash');
		$this->redrawControl('productForm');
		$this->redrawControl('product');
	}

    /**
	 * @return \CMS\AdminModule\Forms\CalendarProductForm
	 */
    protected function createComponentCalendarProductForm()
    {
        $form = $this->productFormFactory->create();

        if ($this->action === 'new')
            $form->onSuccess[] = $this->productFormSubmitted;
        else if ($this->action === 'edit')
            $form->onSuccess[] = $this->editProductFormSubmitted;

        return $form;
    }

	/**
	 * @return \CMS\AdminModule\Forms\GalleryForm
	 */
	protected function createComponentMultipleFileUploader()
	{
		return $this->multipleFileUploaderFactory->create($this['calendarProductForm']['images']);
	}

    /**
	 * @param Form $form
	 * @throws \Nette\Application\BadRequestException
	 */
    public function productFormSubmitted(Form $form)
    {
        $values = $form->getValues();

        $images = $this['multipleFileUploader']->getFiles($form->getHttpData());

        $article = $this->products->createRow((array) $values);

		$this->products->saveImages($article->id, $images);

        $this->flashMessage('Produkt byl úspěšně vytvořen.', 'success');
        $this->redirect('CalendarProduct:default');
    }

    /**
	 * @param Form $form
	 */
    public function editProductFormSubmitted(Form $form)
    {
        $values = $form->getValues();
        $id = $this->getParameter('id');

        $images = $this['multipleFileUploader']->getFiles($form->getHttpData());

        $article = $this->products->findOneBy(['id' => $id]);
        $article->update((array) $values);

		$this->products->saveImages($article->id, $images);

        $this->flashMessage('Produkt byl úspěšně upraven.', 'success');
        $this->redirect('CalendarProduct:default');
    }

    /**
	 * @return CalendarProductGrid
	 */
    protected function createComponentCalendarProductGrid()
    {
        return new CalendarProductGrid($this->products);
    }

    /**
	 * @return \CMS\AdminModule\Components\AssignItem
	 */
    protected function createComponentAssignItem()
    {
        return $this->assignItemFactory->create($this['calendarProductForm']['content']->getHtmlId());
    }
}
