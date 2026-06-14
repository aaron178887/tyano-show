<?php

namespace CMS\FrontModule\Components;

use CMS\Model\LocaleManager;
use CMS\Model\PageManager;

/**
 * Class PageSitemapItemProvider
 * @package CMS\FrontModule\Components
 */
class PageSitemapItemProvider implements ISitemapItemProvider
{

	/**
	 *
	 */
	const ACTION_ID = 1;

	/** @var  PageManager */
	protected $pages;

	/** @var LocaleManager  */
	protected $localeManager;

	/**
	 * PageSitemapItemProvider constructor.
	 * @param PageManager $pages
	 * @param LocaleManager $localeManager
	 */
	public function __construct(PageManager $pages, LocaleManager $localeManager)
	{
		$this->pages = $pages;
		$this->localeManager = $localeManager;
	}

	/**
	 * @param $locale
	 * @return \Nette\Database\Table\Selection
	 */
	public function getAll($locale)
	{
		$currentDateTime = new \Nette\Utils\DateTime();

		$slugColumn = $this->localeManager->getColumnNameByLocale('slug', $locale);
		return $this->pages->findAll()
			->select($slugColumn . ' AS slug')
			->where($slugColumn . ' IS NOT NULL')
			->where('active', true)
			->where('category_id <> ? OR category_id IS NULL', self::ACTION_ID)
			->where('published <= ?', $currentDateTime);
	}
}
