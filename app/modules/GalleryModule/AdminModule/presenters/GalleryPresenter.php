<?php


namespace CMS\AdminModule\Presenters;

use CMS\AdminModule\Components\AjaxSlugGenerator;
use CMS\AdminModule\Forms\WatermarkForm;
use CMS\AdminModule\Grids\GalleryGrid;
use CMS\Model\GalleryManager;
use Nette\Application\UI\Form;
use Nette\Application\UI\Multiplier;
use Nette\Utils\DateTime;
use Nette\Utils\Strings;

/**
 * Class GalleryPresenter
 * @package CMS\AdminModule\Presenters
 */
class GalleryPresenter extends SecuredPresenter
{

	/** @var  GalleryManager @inject */
	public $galleries;

	/** @var  \CMS\AdminModule\Forms\IGalleryFormFactory @inject */
	public $galleryFormFactory;

	/** @var  \CMS\AdminModule\Components\IMultipleFileUploaderFactory @inject */
	public $multipleFileUploaderFactory;

	public function renderNew()
	{
		$this->template->watermark = $this->getWatermark();
		$this->renderLocaleSwitcher();
	}

	/**
	 * @param $id
	 */
	public function renderEdit($id)
	{
		$gallery = $this->galleries->findOneBy(['id' => $id]);

		if ( !$gallery ) {
			$this->flashMessage('Tato galerie neexistuje!', 'danger');
			$this->redirect('Gallery:default');
		}

		$this->template->images = $this->galleries->getImages($gallery->id);
		$this->template->galleryPath = $this->context->parameters['moduleParams']['gallery']['galleryPath'] . '/' . $gallery->id;

		$galleryArray = $gallery->toArray();
		$this['galleryForm']->setDefaults($galleryArray);

		$this->template->gallery = $gallery;
		$this->template->watermark = $this->getWatermark();
		$this->renderLocaleSwitcher();
	}

	/**
	 * @param array $images
	 */
	public function handleUpdateImagesOrder(array $images)
	{
		if ( !$this->presenter->user->isAllowed('Gallery', 'reorder') ) {
			$this->flashMessage('Nemáte dostatečné oprávnění na tuto akci.', 'danger');
			$this->redrawControl('flash');
			$this->redrawControl('galleryForm');
			$this->redrawControl('gallery');

			return;
		}

		$res = $this->galleries->updateImagesOrder($this->getParameter('id'), $images);

		if ( $res )
			$this->flashMessage('Obrázky byly úspěšně přesunuty.', 'success');
		else
			$this->flashMessage('Obrázky se nepodařilo přesunout.', 'danger');

		$this->redrawControl('flash');
		$this->redrawControl('galleryForm');
		$this->redrawControl('gallery');
	}

	/**
	 * @param $imageID
	 * @param array $description
	 */
	public function handleEditImage($imageID, array $description)
	{
		if ( !$this->presenter->user->isAllowed('Gallery', 'editImage') ) {
			$this->flashMessage('Nemáte dostatečné oprávnění na tuto akci.', 'danger');
			$this->redrawControl('flash');

			return;
		}

		$update = [];
		foreach ( $this->localeManager->getLocales() as $locale ) {
			$columnName = $this->localeManager->getColumnNameByLocale('description', $locale);
			$update[$columnName] = $description[$locale];
		}

		$res = $this->galleries->editImage($imageID, $update);

		if ( $res )
			$this->flashMessage('Obrázek byl úspěšně upraven.', 'success');
		else
			$this->flashMessage('Obrázek se nepodařilo upravit.', 'danger');

		$this->redrawControl('flash');
		$this->redrawControl('galleryForm');
		$this->redrawControl('gallery');
	}

	/**
	 * @param $imageID
	 * @param array $description
	 */
	public function handleRotateImage($imageID)
	{
		if ( !$this->presenter->user->isAllowed('Gallery', 'edit') ) {
			$this->flashMessage('Nemáte dostatečné oprávnění na tuto akci.', 'danger');
			$this->redrawControl('flash');

			return;
		}

		$res = $this->galleries->rotateImage($imageID);

		if ( $res )
			$this->flashMessage('Obrázek byl úspěšně otočen.', 'success');
		else
			$this->flashMessage('Obrázek se nepodařilo otočit.', 'danger');

		$this->redrawControl('flash');
		$this->redrawControl('galleryForm');
		$this->redrawControl('gallery');
	}

	/**
	 * @param $imageID
	 */
	public function handleDeleteImage($imageID)
	{
		if ( !$this->presenter->user->isAllowed('Gallery', 'deleteImage') ) {
			$this->flashMessage('Nemáte dostatečné oprávnění na tuto akci.', 'danger');
			$this->redrawControl('flash');

			return;
		}

		$res = $this->galleries->deleteImage($imageID);

		if ( $res )
			$this->flashMessage('Obrázek byl úspěšně smazán.', 'success');
		else
			$this->flashMessage('Obrázek se nepodařilo smazat.', 'danger');

		$this->redrawControl('flash');
		$this->redrawControl('galleryForm');
		$this->redrawControl('gallery');
	}

	/**
	 * @return Multiplier
	 */
	protected function createComponentAjaxSlugGenerator()
	{
		return new Multiplier(function($locale) {
			$controlName = $this['galleryForm']->getControlName('name', $locale);
			$controlSlugName = $this['galleryForm']->getControlName('slug', $locale);

			return new AjaxSlugGenerator($this['galleryForm'][$controlName]->getHtmlId(), $this['galleryForm'][$controlSlugName]->getHtmlId());
		});
	}

	/**
	 * @return \CMS\AdminModule\Forms\GalleryForm
	 */
	protected function createComponentGalleryForm()
	{
		$form = $this->galleryFormFactory->create();

		if ( $this->action === 'new' )
			$form->onSuccess[] = $this->galleryFormSubmitted;
		else if ( $this->action === 'edit' )
			$form->onSuccess[] = $this->editGalleryFormSubmitted;

		return $form;
	}

	/**
	 * @return \CMS\AdminModule\Forms\GalleryForm
	 */
	protected function createComponentMultipleFileUploader()
	{
		return $this->multipleFileUploaderFactory->create($this['galleryForm']['images']);
	}

	/**
	 * @param Form $form
	 * @throws \Nette\Application\BadRequestException
	 */
	public function galleryFormSubmitted(Form $form)
	{
		$values = (array) $form->getValues();

		$values['slug'] = Strings::webalize($values['slug']);

		if ( $this->galleries->findOneBy(['slug' => $values['slug']]) ) {
			$form->addError('Galerie s tímto odkazem již existuje.');

			return;
		}

		$images = $this['multipleFileUploader']->getFiles($form->getHttpData());

		$gallery = $this->galleries->createRow((array) $values);

		$this->galleries->saveImages($gallery->id, $images, $values['watermark']);

		$this->flashMessage('Galerie byla úspěšně vytvořena.', 'success');
		$this->redirect('Gallery:edit', $gallery->id);
	}

	/**
	 * @param Form $form
	 */
	public function editGalleryFormSubmitted(Form $form)
	{
		$values = (array) $form->getValues();

		$values['slug'] = Strings::webalize($values['slug']);

		$id = $this->getParameter('id');

		if ( $this->galleries->findAll()->where('id != ?', $id)->where('slug', $values['slug'])->count() ) {
			$form->addError('Galerie s tímto odkazem již existuje.');

			return;
		}

		$images = $this['multipleFileUploader']->getFiles($form->getHttpData());

		$gallery = $this->galleries->findOneBy(['id' => $id]);
		$gallery->update((array) $values);

		$this->galleries->saveImages($gallery->id, $images, $gallery->watermark);

		$this->flashMessage('Galerie byla úspěšně upravena.', 'success');

		if( $form['upload']->isSubmittedBy())
			$this->redirect('Gallery:edit', $gallery->id);
		else
			$this->redirect('Gallery:default');
	}

	/**
	 * @return null
	 */
	protected function getWatermark()
	{
		$watermark = $this->context->parameters['moduleParams']['gallery']['watermark'];

		return (file_exists($watermark)) ? $watermark : null;
	}

	public function actionWatermark()
	{
		$this->template->watermark = $this->getWatermark();
	}

	public function handleDeleteWatermark()
	{
		@unlink($this->context->parameters['moduleParams']['gallery']['watermark']);

		$this->flashMessage('Vodoznak byl úspěšně smazán.', 'success');
		$this->redirect('this');
	}

	/**
	 * @return GalleryGrid
	 */
	protected function createComponentGalleryGrid()
	{
		return new GalleryGrid($this->galleries);
	}

	/**
	 * @return WatermarkForm
	 */
	protected function createComponentWatermarkForm()
	{
		$form = new WatermarkForm();
		$form->onSuccess[] = $this->watermarkFormSubmitted;

		return $form;
	}

	/**
	 * @param $form
	 */
	public function watermarkFormSubmitted($form)
	{
		$watermark = $form->getValues()->watermark;

		if ( $watermark->isImage() ) {
			$watermark = $watermark->toImage();

			$galleriesDir = $this->context->parameters['moduleParams']['gallery']['galleryPath'];
			if ( !is_dir($galleriesDir) )
				@mkdir($galleriesDir);

			$watermarkPath = $this->context->parameters['moduleParams']['gallery']['watermark'];

			$watermark->save($watermarkPath, \Nette\Utils\Image::PNG);
		}


		$this->flashMessage('Vodoznak byl úspěšně uložen.', 'success');
		$this->redirect('this');
	}
}
