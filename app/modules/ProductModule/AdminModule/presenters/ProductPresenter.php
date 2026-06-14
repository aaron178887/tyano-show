<?php


namespace CMS\AdminModule\Presenters;

use CMS\AdminModule\Components\AjaxSlugGenerator;
use CMS\AdminModule\Grids\ProductGrid;
use CMS\Model\ProductManager;
use CMS\Model\ProductCategoryManager;
use CMS\Model\ProductReviewManager;
use Nette\Application\UI\Form;
use Nette\Application\UI\Multiplier;
use Nette\Utils\DateTime;
use Nette\Utils\Strings;

/**
 * Class ProductPresenter
 * @package CMS\AdminModule\Presenters
 */
class ProductPresenter extends SecuredPresenter
{

    /** @var  ProductManager @inject */
    public $products;

	/** @var  ProductReviewManager @inject */
    public $review;

	/** @var  ProductCategoryManager @inject */
    public $productCategories;

    /** @var  \CMS\AdminModule\Components\IAssignItemFactory @inject */
    public $assignItemFactory;

    /** @var  \CMS\AdminModule\Forms\IProductFormFactory @inject */
    public $productFormFactory;

	/** @var  \CMS\AdminModule\Components\IMultipleFileUploaderFactory @inject */
	public $multipleFileUploaderFactory;


	public function renderReview($id)
    {
		$reviews = $this->review->findAll()->where('product_id = ?', $id);

		$this->template->reviews = $reviews;
    }

	public function renderReviewEdit($id, $reviewId)
    {
		$review = $this->review->findOneBy(['id' => $reviewId]);

		if (!$review) {
            $this->flashMessage('Tato recenze neexistuje!', 'danger');
            $this->redirect('Product:review', $id);
        }

        $this['reviewForm']->setDefaults($review->toArray());

        $this->template->reviews = $review;
    }

	public function handleDeleteReview($id, $reviewId)
    {
        $review = $this->review->findOneBy(['id' => $reviewId]);

        if (!$review) {
            $this->flashMessage('Tato recenze neexistuje.', 'danger');
            $this->redirect('Product:review', $id);
        }

        $review->delete();

        $this->flashMessage('Recenze byla úspěšně smazána.', 'success');
        $this->redirect('Product:review', $id);
    }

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
            $this->redirect('Product:default');
        }

        $this['productForm']->setDefaults($article->toArray());

        $this->template->productImagesPath = $this->context->parameters['moduleParams']['product']['imagesPath'] . '/' . $article->id;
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
	 * @return Multiplier
	 */
    protected function createComponentAjaxSlugGenerator()
    {
        return new Multiplier(function ($locale) {
            $controlName = $this['productForm']->getControlName('name', $locale);
            $controlSlugName = $this['productForm']->getControlName('slug', $locale);

            return new AjaxSlugGenerator($this['productForm'][$controlName]->getHtmlId(), $this['productForm'][$controlSlugName]->getHtmlId());
        });
    }

    /**
	 * @return \CMS\AdminModule\Forms\ProductForm
	 */
    protected function createComponentProductForm()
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
		return $this->multipleFileUploaderFactory->create($this['productForm']['images']);
	}

    /**
	 * @param Form $form
	 * @throws \Nette\Application\BadRequestException
	 */
    public function productFormSubmitted(Form $form)
    {
        $values = $form->getValues();

        $values['slug'] = Strings::webalize($values['slug']);

        if ($this->products->findOneBy(['slug' => $values['slug']])) {
            $form->addError('Produkt s tímto odkazem již existuje.');

            return;
        }

        $images = $this['multipleFileUploader']->getFiles($form->getHttpData());

        $article = $this->products->createRow((array) $values);

		$this->products->saveImages($article->id, $images);

        $this->flashMessage('Produkt byl úspěšně vytvořen.', 'success');
        $this->redirect('Product:default');
    }

    /**
	 * @param Form $form
	 */
    public function editProductFormSubmitted(Form $form)
    {
        $values = $form->getValues();
        $id = $this->getParameter('id');

        $values['slug'] = Strings::webalize($values['slug']);

        if ($this->products->findAll()->where('id != ?', $id)->where('slug', $values['slug'])->count()) {
            $form->addError('Produkt s tímto odkazem již existuje.');

            return;
        }

		$images = $this['multipleFileUploader']->getFiles($form->getHttpData());

        $article = $this->products->findOneBy(['id' => $id]);
        $article->update((array) $values);

		$this->products->saveImages($article->id, $images);

        $this->flashMessage('Produkt byl úspěšně upraven.', 'success');
        $this->redirect('Product:default');
    }

	/**
	 * @return \CMS\AdminModule\Forms\CategoryForm
	 */
    protected function createComponentReviewForm()
    {
        $form = new Form();

        $form->addText('name', 'Jméno:')
			->setRequired('Zadejte jméno autora.');

		$form->addTextArea('review', 'Recenze:')
			->setRequired('Zadejte recenzi produktu.');

		$form->addCheckbox('active', 'Aktivní')
			->setDefaultValue(1);

        $form->addSubmit('send', 'Uložit');

        if ($this->action === 'review') {
            $form->onSuccess[] = $this->reviewFormSubmitted;
        } else if ($this->action === 'reviewEdit') {
            $form->onSuccess[] = $this->editReviewFormSubmitted;
        }

        return $form;
    }

    /**
	 * @param Form $form
	 * @throws \Nette\Application\BadRequestException
	 */
    public function reviewFormSubmitted(Form $form)
    {
        $values =(array) $form->getValues();

		$values['product_id'] = $this->getParameter('id');
		$values['created'] = new DateTime();

        $this->review->createRow($values);

        $this->flashMessage('Recenze byla úspěšně vytvořena.', 'success');
        $this->redirect('Product:review', $this->getParameter('id'));
    }

    /**
	 * @param Form $form
	 */
    public function editReviewFormSubmitted(Form $form)
    {
        $values = $form->getValues();

        $id = $this->getParameter('reviewId');
        $values['id'] = $id;

        $review = $this->review->findOneBy(['id' => $id]);
        $review->update((array) $values);

        $this->flashMessage('Recenze byla úspěšně upravena.', 'success');
        $this->redirect('Product:review', $this->getParameter('id'));
    }

    /**
	 * @return ProductGrid
	 */
    protected function createComponentProductGrid()
    {
        return new ProductGrid($this->products, $this->productCategories);
    }

    /**
	 * @return \CMS\AdminModule\Components\AssignItem
	 */
    protected function createComponentAssignItem()
    {
        return $this->assignItemFactory->create($this['productForm']['content']->getHtmlId());
    }
}
