<?php

namespace CMS\FrontModule\Renderable;


use CMS\FrontModule\Components\BaseControl;
use CMS\Model\GalleryManager;

/**
 * Class GalleryRenderer
 * @package CMS\FrontModule\Renderable
 */
class GalleryRenderer extends BaseControl
{

	/**
	 * @var \Nette\ComponentModel\IContainer
	 */
	protected $id;

	/**
	 * @var string
	 */
	protected $galleryPath;

	/** @var \CMS\Model\GalleryManager */
	protected $galleries;

	/**
	 * @var bool
	 */
	public $renderGalleryName = true;

	/**
	 * GalleryRenderer constructor.
	 * @param \Nette\ComponentModel\IContainer $id
	 * @param null $galleryPath
	 * @param GalleryManager $galleries
	 */
	public function __construct($id, $galleryPath, GalleryManager $galleries)
	{
		parent::__construct();

		$this->id = $id;
		$this->galleryPath = $galleryPath;
		$this->galleries = $galleries;
	}

	/**
	 * @param $presenter
	 */
	protected function attached($presenter)
	{
		parent::attached($presenter);

		$galleries = $this->galleries->findAll();

		if ( $this->id )
			$galleries->where('id = ?', $this->id);

		$this->template->renderGalleryName = $this->renderGalleryName;
		$this->template->galleries = $galleries->order('id DESC');
		$this->template->galleryPath = $this->galleryPath;
	}
}
