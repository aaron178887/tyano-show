<?php

namespace CMS\AdminModule\Grids;


use CMS\Model\CategoryManager;
use Nette\Utils\Html;
use NiftyGrid\DataSource\NDataSource;
use NiftyGrid\Grid;

/**
 * Class CategoryGrid
 * @package CMS\AdminModule\Grids
 */
class CategoryGrid extends Grid
{

	/** @var CategoryManager */
	protected $categories;

	/**
	 * @param CategoryManager $categories
	 */
	public function __construct(CategoryManager $categories)
	{
		parent::__construct();
		$this->categories = $categories;
	}

	/**
	 * @param $presenter
	 */
	protected function configure($presenter)
	{
		$source = new NDataSource($this->categories->findAll()->select('category.id, category.name, COUNT(DISTINCT(:page.id)) AS page_count')->group('category.id'));
		$this->setDataSource($source);

		$this->setPerPageValues([10, 20, 40]);

		$this->setDefaultOrder('category.id DESC');

		$this->addColumn('name', 'Název')
			->setTextFilter();

		$this->addColumn('page_count', 'Počet stránek v kategorii');

		if ( $this->presenter->user->isAllowed('Category', 'edit') ){
			$this->addButton('edit', 'Upravit')
				->setText('Upravit')
				->setClass('btn-primary btn-xs')
				->setIcon('fa fa-fw fa-pencil')
				->setAjax(false)
				->setLink(function ($row) use ($presenter) {
					return $presenter->link('Category:edit', $row['id']);
				});
		}


		if ( $this->presenter->user->isAllowed('Category', 'delete') ){
			$this->addButton('delete', 'Smazat')
				->setText('Smazat')
				->setClass('btn-danger btn-xs')
				->setIcon('fa fa-fw fa-trash-o')
				->setLink(function ($row) {
					return $this->link('delete!', $row['id']);
				})
				->setConfirmationDialog('Určitě chcete odstranit tuto kategorii?');

			$this->addAction('delete', 'Smazat')
				->setConfirmationDialog('Určitě chcete vybrané kategorie smazat?')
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
		if ( !$this->presenter->user->isAllowed('Category', 'delete') ){
			$this->flashMessage('Nemáte dostatečné oprávnění na tuto akci.', 'danger');
			$this->presenter->redirect('this');
		}

		$result = $this->categories->delete($id);

		if ( !$result )
			$this->flashMessage('Vybraná kategorie neexistuje.', 'danger');
		elseif ($result == -1)
			$this->flashMessage('Tato kategorie nelze smazat, protože se v ní nachází stránky.', 'danger');
		elseif ( $result == 1 )
			$this->flashMessage('Kategorie byla úspěšně smazána.', 'success');
		else
			$this->flashMessage('Vybrané kategorie byly úspěšně smazány.', 'success');

		$this->presenter->redirect('this');
	}
}
