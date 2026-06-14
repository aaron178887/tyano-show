<?php

namespace CMS\AdminModule\Grids;


use CMS\Model\PageManager;
use CMS\Model\CategoryManager;
use Nette\Utils\Html;
use NiftyGrid\DataSource\NDataSource;
use NiftyGrid\Grid;

/**
 * Class PageGrid
 * @package CMS\AdminModule\Grids
 */
class PageGrid extends Grid
{

	/** @var PageManager */
	protected $pages;

	/** @var CategoryManager */
	protected $categories;

	/**
	 * @param PageManager $pages
	 * @param CategoryManager $categories
	 */
	public function __construct(PageManager $pages, CategoryManager $categories)
	{
		parent::__construct();
		$this->pages = $pages;
		$this->categories = $categories;
	}

	/**
	 * @param $presenter
	 */
	protected function configure($presenter)
	{
		$source = new NDataSource($this->pages->findAll()->select('page.id, page.name, page.active, category.id AS category_id, category.name AS category_name'));
		$this->setDataSource($source);

		$this->setPerPageValues([10, 20, 40]);

		$this->setDefaultOrder('page.id DESC');

		$this->addColumn('name', 'Název')
			->setRendererx(function ($row) {
				return Html::el('a')->setHref($this->presenter->link('Page:edit', $row['id']))->setText($row['name']);
			})
			->setTableName('page.name')
			->setTextFilter();
		$this->addColumn('category_name', 'Kategorie')
			->setTableName('category.id')
			->setSelectFilter($this->categories->findAll()->order('id DESC')->fetchPairs('id', 'name'), 'Vyberte kategorii')
			->setRendererx(function ($row) {
				return $row['category_id'] ? $row['category_name'] : Html::el('span')->setText('Nezařazeno')->addClass('badge');
			});

		$this->addColumn('active', 'Aktivní')
			->setBooleanFilter()
			->setRendererx(function ($row) {
				$el = Html::el('span')->addClass('badge');
				if ( $row['active'] )
					$el->addClass('alert-success')->setText('Ano');
				else
					$el->addClass('alert-danger')->setText('Ne');

				return $el;
			});

		if ( $this->presenter->user->isAllowed('Page', 'edit') ){
			$this->addButton('edit', 'Upravit')
				->setText('Upravit')
				->setClass('btn-primary btn-xs')
				->setIcon('fa fa-fw fa-pencil')
				->setAjax(false)
				->setLink(function ($row) use ($presenter) {
					return $presenter->link('Page:edit', $row['id']);
				});
		}


		if ( $this->presenter->user->isAllowed('Page', 'delete') ){
			$this->addButton('delete', 'Smazat')
				->setText('Smazat')
				->setClass('btn-danger btn-xs')
				->setIcon('fa fa-fw fa-trash-o')
				->setLink(function ($row) {
					return $this->link('delete!', $row['id']);
				})
				->setConfirmationDialog('Určitě chcete odstranit tuto stránku?');

			$this->addAction('delete', 'Smazat')
				->setConfirmationDialog('Určitě chcete vybrané stránky smazat?')
				->setCallback(function ($id) {
					return $this->handleDelete($id);
				});
		}
	}

	/**
	 * @param $id
	 */
	public function handleDelete($id)
	{
		if ( !$this->presenter->user->isAllowed('Page', 'delete') ){
			$this->flashMessage('Nemáte dostatečné oprávnění na tuto akci.', 'danger');
			$this->presenter->redirect('this');
		}

		$result = $this->pages->delete($id);

		if ( !$result )
			$this->flashMessage('Vybraná stránka neexistuje.', 'danger');
		elseif ( $result == 1 )
			$this->flashMessage('Stránka byla úspěšně smazána.', 'success');
		else
			$this->flashMessage('Vybrané stránky byly úspěšně smazány.', 'success');

		$this->presenter->redirect('this');
	}
}
