<?php


namespace CMS\AdminModule\MenuAssignable;


use CMS\AdminModule\IMenuAssignable;
use CMS\Model\LocaleManager;
use CMS\Model\NewsManager;

/**
 * Class NewsAssignable
 * @package CMS\AdminModule\MenuAssignable
 */
class NewsAssignable implements IMenuAssignable
{

	/**
	 * All news ID
	 */
	const ALL_NEWS = 'all';

	/**
	 * @var string
	 */
	private $baseLink = 'News:default';

	/**
	 * @var NewsManager
	 */
	protected $news;

	/**
	 * @var LocaleManager
	 */
	protected $localeManager;

	/**
	 * NewsAssignable constructor.
	 * @param NewsManager $news
	 * @param LocaleManager $localeManager
	 */
	public function __construct(NewsManager $news, LocaleManager $localeManager)
	{
		$this->news = $news;
		$this->localeManager = $localeManager;
	}

	/**
	 * @param $id
	 * @return bool|int
	 */
	public function checkItemExistence($id)
	{
		if ( $id === self::ALL_NEWS )
			return true;

		return $this->news->findAll()->where('id', $id)->count();
	}

	/**
	 * @return array
	 */
	public function getValues()
	{
		$values = $this->news->findAll()->order('id DESC')->fetchPairs('id', 'name');

		return [self::ALL_NEWS => '=== Všechny novinky ==='] + $values;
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
		if ( $id === self::ALL_NEWS )
			return null;

		$column = $this->localeManager->getColumnName('slug');
		$article = $this->news->findAll()->where('id = ?', $id)->select('slug, ' . $column)->fetch();

		if ( !$article )
			return null;

		if ( !$article->$column )
			return $article->slug;

		return $article->$column;
	}

}
