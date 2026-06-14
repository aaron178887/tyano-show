<?php


namespace CMS\AdminModule\MenuAssignable;


use CMS\AdminModule\IMenuAssignable;
use CMS\Model\CategoryManager;
use CMS\Model\LocaleManager;

/**
 * Class CategoryAssignable
 * @package CMS\AdminModule\MenuAssignable
 */
class CategoryAssignable implements IMenuAssignable
{

	/**
	 * All categories ID
	 */
	const ALL_CATEGORIES = 'all';

	/**
	 * @var string
	 */
	private $baseLink = 'Category:default';

	/**
	 * @var CategoryManager
	 */
	protected $categories;

	/**
	 * @var LocaleManager
	 */
	protected $localeManager;

	/**
	 * CategoryAssignable constructor.
	 * @param CategoryManager $categories
	 * @param LocaleManager $localeManager
	 */
	public function __construct(CategoryManager $categories, LocaleManager $localeManager)
	{
		$this->categories = $categories;
		$this->localeManager = $localeManager;
	}

	/**
	 * @param $id
	 * @return bool|int
	 */
	public function checkItemExistence($id)
	{
		if ( $id === self::ALL_CATEGORIES )
			return true;

		return $this->categories->findAll()->where('id', $id)->count();
	}

	/**
	 * @return array
	 */
	public function getValues()
	{
		$values = $this->categories->findAll()->order('id DESC')->fetchPairs('id', 'name');

		return [self::ALL_CATEGORIES => '=== Všechny kategorie ==='] + $values;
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
		if ( $id === self::ALL_CATEGORIES )
			return null;

		$column = $this->localeManager->getColumnName('slug');
		$category = $this->categories->findAll()->where('id = ?', $id)->select('slug, ' . $column)->fetch();

		if ( !$category )
			return null;

		if ( !$category->$column )
			return $category->slug;

		return $category->$column;
	}

}
