<?php

namespace CMS\AdminModule\AssignItem;


use CMS\Model\GalleryManager;
use Nette\Application\UI\Control;

/**
 * Class GalleryAssign
 * @package CMS\AdminModule\AssignItem
 */
class GalleryAssign extends Control
{

	/**
	 * @var GalleryManager
	 */
	protected $galleries;

	/**
	 * GalleryAssign constructor.
	 * @param GalleryManager $galleries
	 */
	public function __construct(GalleryManager $galleries)
	{
		$this->galleries = $galleries;

		parent::__construct();
	}

	public function renderJS()
	{
		$this->template->setFile(__DIR__ . '/galleryAssignJS.latte');
		$this->template->render();
	}

	public function render()
	{
		$this->template->galleries = $this->galleries->findAll()->select('gallery.id, gallery.name, COUNT(DISTINCT(:gallery_image.id)) AS images_count')->order('gallery.id DESC')->group('gallery.id');

		$this->template->setFile(__DIR__ . '/galleryAssign.latte');
		$this->template->render();
	}


}
 