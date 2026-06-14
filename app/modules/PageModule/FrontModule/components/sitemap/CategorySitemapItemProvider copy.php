<?php

namespace CMS\FrontModule\Components;

use CMS\Model\CategoryManager;
use CMS\Model\LocaleManager;

/**
 * Class CategorySitemapItemProvider
 * @package CMS\FrontModule\Components
 */
class CategorySitemapItemProvider implements ISitemapItemProvider
{

	/** @var  CategoryManager */
	protected $categories;

	/** @var LocaleManager  */
	public $localeManager;

	/**
	 * CategorySitemapItemProvider constructor.
	 * @param CategoryManager $categories
	 * @param LocaleManager $localeManager
	 */
	public function __construct(CategoryManager $categories, LocaleManager $localeManager)
	{
		$this->categories = $categories;
		$this->localeManager = $localeManager;
	}

	/**
	 * @param $locale
	 * @return \Nette\Database\Table\Selection
	 */
	public function getAll($locale)
	{
		$slugColumn = $this->localeManager->getColumnNameByLocale('slug', $locale);
		return $this->categories->findAll()
			->select($slugColumn . ' AS slug')
			->where($slugColumn . ' IS NOT NULL');
	}

}
