<?php

namespace CMS\FrontModule\Presenters;

use CMS\FrontModule\Components\FrontPaginator;
use CMS\Model\GalleryManager;
use CMS\FrontModule\Renderable\IGalleryRendererFactory;

/**
 * Class GalleryPresenter
 * @package CMS\FrontModule\Presenters
 */
class GalleryPresenter extends BasePresenter
{

	/** @var  GalleryManager @inject */
	public $galleries;

	/** @var  IGalleryRendererFactory @inject */
	public $galleryRendererFactory;

	/**
	 * @var int
	 */
	protected $galleryID;

	/**
	 * @param $id
	 * @throws \Nette\Application\BadRequestException
	 */
	public function actionDefault($id)
	{

		if ( $id ) {
			$slugCol = $this->localeManager->getColumnName('slug');
			$gallery = $this->galleries->findAll()
				->where("$slugCol = ? OR slug = ?", $id, $id)
				->limit(1)
				->fetch();

			if ( !$gallery )
				throw new \Nette\Application\BadRequestException('Galerie nebyla nalezena.');

			$this->galleryID = $gallery->id;
			$this['galleryRenderer']->renderGalleryName = false;

			$this->template->gallery = $gallery;

			$this->doResourceRoutine($gallery);

		} else {
			$this->setView('list');

			$this['paginator']->paginator->itemsPerPage = 8;
			$this['paginator']->paginator->itemCount = $this->galleries->findAll()->count('*');

			$galleries = $this->galleries->findAll()
				->order('id DESC')
				->limit($this['paginator']->paginator->itemsPerPage, $this['paginator']->paginator->offset);

			$this->template->galleries = $galleries;
		}

		$this->template->galleryPath = $this->context->parameters['moduleParams']['gallery']['galleryPath'];
	}

	/**
	 * @return FrontPaginator
	 */
	protected function createComponentPaginator()
	{
		$paginator = new FrontPaginator();

		return $paginator;
	}

	/**
	 * @return \CMS\FrontModule\Renderable\GalleryRenderer
	 */
	protected function createComponentGalleryRenderer()
	{
		return $this->galleryRendererFactory->create($this->galleryID);
	}
}
