<?php


namespace CMS\AdminModule\DashboardWidgets;


use CMS\Model\GalleryManager;
use Nette\Utils\Html;

/**
 * Class GalleryList
 * @package CMS\AdminModule\DashboardWidgets
 */
class GalleryList extends BaseItemList
{

	/**
	 * GalleryList constructor.
	 * @param \Nette\ComponentModel\IContainer $widgetParams
	 * @param GalleryManager $galleries
	 */
	public function __construct($widgetParams, GalleryManager $galleries)
	{
		$list = $galleries->findAll()->order('id DESC')->limit(5);

		parent::__construct($widgetParams, $list);
	}

	/**
	 * @param $presenter
	 */
	protected function attached($presenter)
	{
		$this->addColumn('name', 'Název', function ($row) use ($presenter) {
			return Html::el('a')->setHref($presenter->link('Gallery:edit', $row['id']))->setText($row['name']);
		});

		parent::attached($presenter);
	}

}
