<?php


namespace CMS\AdminModule\DashboardWidgets;


use CMS\Model\PageManager;
use Nette\Utils\Html;

/**
 * Class PageList
 * @package CMS\AdminModule\DashboardWidgets
 */
class PageList extends BaseItemList
{

	/**
	 * PageList constructor.
	 * @param \Nette\ComponentModel\IContainer $widgetParams
	 * @param PageManager $pages
	 */
	public function __construct($widgetParams, PageManager $pages)
	{
		$list = $pages->findAll()->order('id DESC')->limit(5);

		parent::__construct($widgetParams, $list);
	}

	/**
	 * @param $presenter
	 */
	protected function attached($presenter)
	{
		$this->addColumn('name', 'Název', function ($row) use ($presenter) {
			return Html::el('a')->setHref($presenter->link('Page:edit', $row['id']))->setText($row['name']);
		});
		$this->addColumn('active', 'Aktivní', function ($row) use ($presenter) {
			$text = $row['active'] ? 'Ano' : 'Ne';
			$class = $row['active'] ? 'label-success' : 'label-danger';

			return Html::el('span')->addClass('label')->addClass($class)->setText($text);
		});

		parent::attached($presenter);
	}

}
 