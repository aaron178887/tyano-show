<?php

namespace CMS\FrontModule\Components;

use CMS\Model\LocaleManager;
use CMS\Model\NewsManager;

/**
 * Class NewsSitemapItemProvider
 * @package CMS\FrontModule\Components
 */
class NewsSitemapItemProvider implements ISitemapItemProvider
{
	/** @var  NewsManager */
	protected $news;

	/** @var LocaleManager  */
	protected $localeManager;

	/**
	 * NewsSitemapItemProvider constructor.
	 * @param NewsManager $news
	 * @param LocaleManager $localeManager
	 */
	public function __construct(NewsManager $news, LocaleManager $localeManager)
	{
		$this->news = $news;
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
		return $this->news->findAll()
			->select($slugColumn . ' AS slug')
			->where($slugColumn . ' IS NOT NULL')
			->where('active', true)
			->where('published <= ?', $currentDateTime);
	}
}
