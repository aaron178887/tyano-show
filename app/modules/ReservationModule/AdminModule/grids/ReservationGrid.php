<?php

namespace CMS\AdminModule\Grids;


use CMS\Model\ReservationManager;
use Nette\Utils\Html;
use NiftyGrid\DataSource\NDataSource;
use NiftyGrid\Grid;

/**
 * Class ReservationGrid
 * @package CMS\AdminModule\Grids
 */
class ReservationGrid extends Grid
{

	/** @var ReservationManager */
	protected $reservations;

	/**
	 * @param ReservationManager $reservations
	 */
	public function __construct(ReservationManager $reservations)
	{
		parent::__construct();
		$this->reservations = $reservations;
	}

	/**
	 * @param $presenter
	 */
	protected function configure($presenter)
	{
		$source = new NDataSource($this->reservations->findAll()->select('reservation.id, reservation.name, reservation.state, reservation.date, reservation.time'));
		$this->setDataSource($source);

		$this->setPerPageValues([10, 20, 40]);

		$this->setDefaultOrder('reservation.id DESC');

		$this->addColumn('name', 'Jméno')
			->setRendererx(function ($row) {
				return Html::el('a')->setHref($this->presenter->link('Reservation:edit', $row['id']))->setText($row['name']);
			})
			->setTableName('reservation.name')
			->setTextFilter();

		$this->addColumn('submitted', 'Datum a čas rezervace')
			->setRendererx(function ($row) {
				return $row['date']->format('j.n.Y') . ', ' . ReservationManager::$times[$row['time']];
			});

		$this->addColumn('state', 'Stav')
			->setSelectFilter(ReservationManager::$states)
			->setRendererx(function ($row) {
				return Html::el('span')->addClass('badge')->setText(ReservationManager::$states[$row['state']]);
			});

		if ( $this->presenter->user->isAllowed('Reservation', 'edit') ){
			$this->addButton('edit', 'Upravit')
				->setText('Upravit')
				->setClass('btn-primary btn-xs')
				->setIcon('fa fa-fw fa-pencil')
				->setAjax(false)
				->setLink(function ($row) use ($presenter) {
					return $presenter->link('Reservation:edit', $row['id']);
				});
		}

		if ( $this->presenter->user->isAllowed('Reservation', 'delete') ){
			$this->addButton('delete', 'Smazat')
				->setText('Smazat')
				->setClass('btn-danger btn-xs')
				->setIcon('fa fa-fw fa-trash-o')
				->setLink(function ($row) {
					return $this->link('delete!', $row['id']);
				})
				->setConfirmationDialog('Určitě chcete odstranit tuto rezervaci?');

			$this->addAction('delete', 'Smazat')
				->setConfirmationDialog('Určitě chcete vybrané rezervace smazat?')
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
		if ( !$this->presenter->user->isAllowed('Reservation', 'delete') ){
			$this->flashMessage('Nemáte dostatečné oprávnění na tuto akci.', 'danger');
			$this->presenter->redirect('this');
		}

		$result = $this->reservations->delete($id);

		if ( !$result )
			$this->flashMessage('Vybraná rezervace neexistuje.', 'danger');
		elseif ( $result == 1 )
			$this->flashMessage('Rezervace byla úspěšně smazána.', 'success');
		else
			$this->flashMessage('Vybrané rezervace byly úspěšně smazány.', 'success');

		$this->presenter->redirect('this');
	}
}
