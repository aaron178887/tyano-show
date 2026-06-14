<?php


namespace CMS\AdminModule\MenuAssignable;


use CMS\AdminModule\IMenuAssignable;
use CMS\Model\GalleryManager;
use CMS\Model\LocaleManager;

/**
 * Class GalleryAssignable
 * @package CMS\AdminModule\MenuAssignable
 */
class GalleryAssignable implements IMenuAssignable
{

	/**
	 * All galleries ID
	 */
	const ALL_GALLERIES = 'all';

	/**
	 * @var string
	 */
	private $baseLink = 'Gallery:default';

	/**
	 * @var GalleryManager
	 */
	protected $galleries;

	/**
	 * @var LocaleManager
	 */
	protected $localeManager;

	/**
	 * GalleryAssignable constructor.
	 * @param GalleryManager $galleries
	 * @param LocaleManager $localeManager
	 */
	public function __construct(GalleryManager $galleries, LocaleManager $localeManager)
	{
		$this->galleries = $galleries;
		$this->localeManager = $localeManager;
	}

	/**
	 * @param $id
	 * @return bool|int
	 */
	public function checkItemExistence($id)
	{
		if ( $id === self::ALL_GALLERIES )
			return true;

		return $this->galleries->findAll()->where('id', $id)->count();
	}

	/**
	 * @return array
	 */
	public function getValues()
	{
		$values = $this->galleries->findAll()->order('id DESC')->fetchPairs('id', 'name');

		return [self::ALL_GALLERIES => '=== Všechny galerie ==='] + $values;
	}

	/**
	 * @return string
	 */
	public function getBaseLink()
	{
		return $this->baseLink;
	}

	/**
	 * @param $id
	 * @return null
	 */
	public function getLinkParam($id)
	{
		if ( $id === self::ALL_GALLERIES )
			return null;

		$column = $this->localeManager->getColumnName('slug');
		$gallery = $this->galleries->findAll()->where('id = ?', $id)->select('slug, ' . $column)->fetch();

		if ( !$gallery )
			return null;

		if ( !$gallery->$column )
			return $gallery->slug;

		return $gallery->$column;
	}

}
