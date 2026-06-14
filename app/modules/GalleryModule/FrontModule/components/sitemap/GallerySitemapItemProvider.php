<?php

namespace CMS\FrontModule\Components;

use CMS\Model\GalleryManager;
use CMS\Model\LocaleManager;

/**
 * Class GallerySitemapItemProvider
 * @package CMS\FrontModule\Components
 */
class GallerySitemapItemProvider implements ISitemapItemProvider
{

	/** @var  GalleryManager */
	protected $galleries;

	/** @var LocaleManager  */
	public $localeManager;

	/**
	 * GallerySitemapItemProvider constructor.
	 * @param GalleryManager $galleries
	 * @param LocaleManager $localeManager
	 */
	public function __construct(GalleryManager $galleries, LocaleManager $localeManager)
	{
		$this->galleries = $galleries;
		$this->localeManager = $localeManager;
	}

	/**
	 * @param $locale
	 * @return \Nette\Database\Table\Selection
	 */
	public function getAll($locale)
	{
		$slugColumn = $this->localeManager->getColumnNameByLocale('slug', $locale);
		return $this->galleries->findAll()
			->select($slugColumn . ' AS slug')
			->where($slugColumn . ' IS NOT NULL');
	}

}
