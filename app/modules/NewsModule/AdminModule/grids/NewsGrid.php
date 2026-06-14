<?php

namespace CMS\AdminModule\Grids;


use CMS\Model\NewsManager;
use Nette\Utils\Html;
use NiftyGrid\DataSource\NDataSource;
use NiftyGrid\Grid;

/**
 * Class NewsGrid
 * @package CMS\AdminModule\Grids
 */
class NewsGrid extends Grid
{

	/** @var NewsManager */
	protected $news;

	/**
	 * @param NewsManager $news
	 */
	public function __construct(NewsManager $news)
	{
		parent::__construct();
		$this->news = $news;
	}

	/**
	 * @param $presenter
	 */
	protected function configure($presenter)
	{
		$source = new NDataSource($this->news->findAll()->select('news.id, news.name, news.active, news.hp'));
		$this->setDataSource($source);

		$this->setPerPageValues([10, 20, 40]);

		$this->setDefaultOrder('news.id DESC');

		$this->addColumn('name', 'Název')
			->setRendererx(function ($row) {
				return Html::el('a')->setHref($this->presenter->link('News:edit', $row['id']))->setText($row['name']);
			})
			->setTableName('news.name')
			->setTextFilter();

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

		$this->addColumn('hp', 'Zobrazit na hlavní stránce')
			->setBooleanFilter()
			->setRendererx(function ($row) {
				$el = Html::el('span')->addClass('badge');
				if ( $row['hp'] )
					$el->addClass('alert-success')->setText('Ano');
				else
					$el->addClass('alert-danger')->setText('Ne');

				return $el;
			});

		if ( $this->presenter->user->isAllowed('News', 'edit') ){
			$this->addButton('edit', 'Upravit')
				->setText('Upravit')
				->setClass('btn-primary btn-xs')
				->setIcon('fa fa-fw fa-pencil')
				->setAjax(false)
				->setLink(function ($row) use ($presenter) {
					return $presenter->link('News:edit', $row['id']);
				});
		}


		if ( $this->presenter->user->isAllowed('News', 'delete') ){
			$this->addButton('delete', 'Smazat')
				->setText('Smazat')
				->setClass('btn-danger btn-xs')
				->setIcon('fa fa-fw fa-trash-o')
				->setLink(function ($row) {
					return $this->link('delete!', $row['id']);
				})
				->setConfirmationDialog('Určitě chcete odstranit tuto novinku?');

			$this->addAction('delete', 'Smazat')
				->setConfirmationDialog('Určitě chcete vybrané novinky smazat?')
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
		if ( !$this->presenter->user->isAllowed('News', 'delete') ){
			$this->flashMessage('Nemáte dostatečné oprávnění na tuto akci.', 'danger');
			$this->presenter->redirect('this');
		}

		$result = $this->news->delete($id);

		if ( !$result )
			$this->flashMessage('Vybraná novinka neexistuje.', 'danger');
		elseif ( $result == 1 )
			$this->flashMessage('Novinka byla úspěšně smazána.', 'success');
		else
			$this->flashMessage('Vybrané novinky byly úspěšně smazány.', 'success');

		$this->presenter->redirect('this');
	}
}
