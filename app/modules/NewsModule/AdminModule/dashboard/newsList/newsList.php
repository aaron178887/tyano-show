<?php


namespace CMS\AdminModule\DashboardWidgets;


use CMS\Model\NewsManager;
use Nette\Utils\Html;

/**
 * Class NewsList
 * @package CMS\AdminModule\DashboardWidgets
 */
class NewsList extends BaseItemList
{

	/**
	 * NewsList constructor.
	 * @param \Nette\ComponentModel\IContainer $widgetParams
	 * @param NewsManager $news
	 */
	public function __construct($widgetParams, NewsManager $news)
	{
		$list = $news->findAll()->order('id DESC')->limit(5);

		parent::__construct($widgetParams, $list);
	}

	/**
	 * @param $presenter
	 */
	protected function attached($presenter)
	{
		$this->addColumn('name', 'Název', function ($row) use ($presenter) {
			return Html::el('a')->setHref($presenter->link('News:edit', $row['id']))->setText($row['name']);
		});
		$this->addColumn('hp', 'Zobrazeno na hlavní stránce', function ($row) use ($presenter) {
			$text = $row['hp'] ? 'Ano' : 'Ne';
			$class = $row['hp'] ? 'label-success' : 'label-danger';

			return Html::el('span')->addClass('label')->addClass($class)->setText($text);
		});

		parent::attached($presenter);
	}

}
 