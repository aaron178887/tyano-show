<?php

namespace CMS\AdminModule\Grids;


use CMS\Model\OrderManager;
use Nette\Utils\Html;
use NiftyGrid\DataSource\NDataSource;
use NiftyGrid\Grid;

/**
 * Class OrderGrid
 * @package CMS\AdminModule\Grids
 */
class OrderGrid extends Grid
{

	/** @var OrderManager */
	protected $orders;

	/**
	 * @param OrderManager $orders
	 */
	public function __construct(OrderManager $orders)
	{
		parent::__construct();
		$this->orders = $orders;
	}

	/**
	 * @param $presenter
	 */
	protected function configure($presenter)
	{
		$source = new NDataSource($this->orders->findAll()->select('order.payment_state, order.phone, order.email, order.id, order.name, order.state, order.submitted, order.shipping, order.payment, order.price, order.payment_price, order.shipping_price, order.discount'));
		$this->setDataSource($source);

		$this->setPerPageValues([10, 20, 40]);

		$this->setDefaultOrder('order.id DESC');

		$this->addColumn('submitted', 'Vytvořena')
			->setRendererx(function ($row) {
				return $row['submitted']->format('j.n.Y G:i');
			})
			->setWidth('130px');

		$this->addColumn('id', 'Č. obj.', '90px')
			->setTextFilter()
			->setRendererx(function($row) {
				return Html::el('div')->addAttributes(['style' => 'text-align:right'])->setText($row['id']);
			})
			->setWidth('80px');

		$this->addColumn('name', 'Jméno a příjmení')
			->setRendererx(function ($row) {
				return Html::el('a')->setHref($this->presenter->link('Order:edit', $row['id']))->setText($row['name']);
			})
			->setTableName('order.name')
			->setTextFilter()
			->setWidth('200px');

		$this->addColumn('phone', 'Telefon')
			->setTableName('order.phone')
			->setTextFilter()
			->setWidth('150px');

		$this->addColumn('email', 'E-mail')
			->setTableName('order.email')
			->setTextFilter()
			->setWidth('250px');

		$this->addColumn('shipping', 'Doprava')
			->setSelectFilter(OrderManager::$shippings)
			->setRendererx(function ($row) {
				return (isset($row['shipping']) ? OrderManager::$shippings[$row['shipping']] : '');
			})
			->setWidth('150px');

		$this->addColumn('payment', 'Platba')
			->setSelectFilter(OrderManager::$payments)
			->setRendererx(function ($row) 
			{
				$container = Html::el('div');

				if(isset($row['shipping']))
				{
					if($row['payment'] == OrderManager::PAYMENT_CARD)
					{
						$payment = Html::el('div')->setText(OrderManager::$payments[$row['payment']]);

						if(isset(OrderManager::$paymentStates[$row['payment_state']]))
						{
							$paymentState = Html::el('i')->setText('['.OrderManager::$paymentStates[$row['payment_state']].']');
						}

						$container->addHtml($payment);
						$container->addHtml($paymentState);
					}
					else
					{
						$payment = Html::el('div')->setText(OrderManager::$payments[$row['payment']]);

						$container->addHtml($payment);
					}
				}

				return $container;
			})
			->setWidth('150px');

		$this->addColumn('price', 'Cena')
			->setTextFilter()
			->setRendererx(function ($row) {
				return Html::el('div')->addAttributes(['style' => 'text-align:right'])->setText(number_format(($row['price'] + $row['payment_price'] + $row['shipping_price'] - $row['discount']), 0, '.', ' ') . ' Kč');
			})
			->setWidth('120px');

		$this->addColumn('state', 'Stav')
			->setSelectFilter(OrderManager::$states)
			->setRendererx(function ($row) {
				return Html::el('span')->addClass('badge')->setText(OrderManager::$states[$row['state']]);
			})
			->setWidth('100px');

		if ( $this->presenter->user->isAllowed('Order', 'edit') ){
			$this->addButton('edit', 'Upravit')
				->setText('Upravit')
				->setClass('btn-primary btn-xs')
				->setIcon('fa fa-fw fa-pencil')
				->setAjax(false)
				->setLink(function ($row) use ($presenter) {
					return $presenter->link('Order:edit', $row['id']);
				});
		}

		if ( $this->presenter->user->isAllowed('Order', 'delete') ){
			$this->addButton('delete', 'Smazat')
				->setText('Smazat')
				->setClass('btn-danger btn-xs')
				->setIcon('fa fa-fw fa-trash-o')
				->setLink(function ($row) {
					return $this->link('delete!', $row['id']);
				})
				->setConfirmationDialog('Určitě chcete odstranit tuto objednávku?');

			$this->addAction('delete', 'Smazat')
				->setConfirmationDialog('Určitě chcete vybrané objednávky smazat?')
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
		if ( !$this->presenter->user->isAllowed('Order', 'delete') ){
			$this->flashMessage('Nemáte dostatečné oprávnění na tuto akci.', 'danger');
			$this->presenter->redirect('this');
		}

		$result = $this->orders->delete($id);

		if ( !$result )
			$this->flashMessage('Vybraná objednávka neexistuje.', 'danger');
		elseif ( $result == 1 )
			$this->flashMessage('Objednávka byla úspěšně smazána.', 'success');
		else
			$this->flashMessage('Vybrané objednávky byly úspěšně smazány.', 'success');

		$this->presenter->redirect('this');
	}
}
