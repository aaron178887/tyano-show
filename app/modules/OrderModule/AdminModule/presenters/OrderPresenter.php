<?php


namespace CMS\AdminModule\Presenters;

use CMS\AdminModule\Grids\OrderGrid;
use CMS\Model\OrderManager;
use CMS\Model\OrderProductManager;
use CMS\Model\ProductManager;
use Nette\Application\UI\Form;
use Nette\Mail\Message;
use Nette\Utils\DateTime;
use CMS\Model\SystemSettingsManager;

/**
 * Class OrderPresenter
 * @package CMS\AdminModule\Presenters
 */
class OrderPresenter extends SecuredPresenter
{

	/** @var  OrderManager @inject */
	public $orders;

	/** @var  OrderProductManager @inject */
	public $orderProduct;

	/** @var ProductManager @inject */
	public $products;

	/** @var  \CMS\AdminModule\Forms\IOrderFormFactory @inject */
	public $orderFormFactory;

	/** @var  SystemSettingsManager @inject */
	public $systemSettings;

	/** @var \CMS\Model\MailSender @inject */
	public $mailSender;


	/**
	 * @param $id
	 */
	public function renderEdit($id)
	{
		$order = $this->orders->findOneBy(['id' => $id]);

		if ( !$order ) {
			$this->flashMessage('Tato objednávka neexistuje!', 'danger');
			$this->redirect('Order:default');
		}

		$orderArray = $order->toArray();
		$orderArray['submitted'] = new DateTime($order['submitted']);
		$orderArray['submitted'] = $orderArray['submitted']->format('j.n.Y G:i');

		$this['orderForm']->setDefaults($orderArray);

		$this->template->order = $order;
		$this->template->orderProducts = $order->related('order_product');
		$this->template->product = $this->products->findOneBy(['id' => $order->product_id]);
		
		if($order->products) {

			$this->template->calendarProducts = json_decode($order->products);

		}

		$this->renderLocaleSwitcher();
	}

	/**
	 * @return \CMS\AdminModule\Forms\OrderForm
	 */
	protected function createComponentOrderForm()
	{
		$form = $this->orderFormFactory->create();

		if ( $this->action === 'edit' )
			$form->onSuccess[] = $this->editOrderFormSubmitted;

		return $form;
	}

	/**
	 * @param Form $form
	 */
	public function editOrderFormSubmitted(Form $form)
	{
		$values = $form->getValues();

		$id = $this->getParameter('id');
		$values['id'] = $id;

		$values['submitted'] = DateTime::createFromFormat('j.n.Y G:i', $values['submitted']);
		$values['discount'] = ($values['discount'] ? $values['discount'] : NULL);
		$values['discount_no_vat'] = ($values['discount_no_vat'] ? $values['discount_no_vat'] : NULL);

		$order = $this->orders->findOneBy(['id' => $id]);	
		$originalState = $order->state;

		$order->update((array) $values);

		if($originalState != $order->state)
		{
			if($order->state == OrderManager::STATE_DONE)
			{
				$order->update(['state_done_date' => new DateTime()]);
			}

			$this->sendEmailNotification($order->id);
		}

		$this->flashMessage('Objednávka byla úspěšně upravena.', 'success');
		$this->redirect('Order:default');
	}


	/**
	 * @param int $orderId
	 */
	protected function sendEmailNotification($orderId)
	{
		$order = $this->orders->findOneBy(['id' => $orderId]);

		if($order->state == OrderManager::STATE_NEW)
		{
			return;
		}

		$template = $this->createTemplate();
			
		$template->order = $order;
		$template->shipping = (isset($order->shipping) ? OrderManager::$shippings[$order->shipping] : '');
		$template->shippingPrice = $order->shipping_price;
		$template->shippingPriceNoVat = $order->shipping_price_no_vat;
		$template->payment = (isset($order->payment) ? OrderManager::$payments[$order->payment] : '');
		$template->paymentPrice = $order->payment_price;
		$template->paymentPriceNoVat = $order->payment_price_no_vat;
		$template->products = $this->orderProduct->findAll()->where('order_id = ?', $order->id);
		$template->productPath = $this->context->parameters['moduleParams']['product']['imagesPath'];
		$template->totalPrice = $order->price + $order->shipping_price + $order->payment_price - $order->discount;
		$template->totalPriceNoVat = $order->price_no_vat + $order->shipping_price_no_vat + $order->payment_price_no_vat - $order->discount_no_vat;

		$mail = new Message();
		$mail->setFrom($this->systemSettings->getAdminSender())
			->addTo($order->email);

		if($order->state == OrderManager::STATE_APPROVED)
		{
			$template->setFile(__DIR__ . '/../templates/Order/mails/orderApproved.latte');
			$mail->setSubject('Schválení objednávky na webu TyANO.cz');
		}
		elseif ($order->state == OrderManager::STATE_DONE)
		{
			$template->setFile(__DIR__ . '/../templates/Order/mails/orderDone.latte');
			$mail->setSubject('Vyřízení objednávky na webu TyANO.cz');
		}
		elseif ($order->state == OrderManager::STATE_STORNO)
		{
			$template->setFile(__DIR__ . '/../templates/Order/mails/orderStorno.latte');
			$mail->setSubject('Storno objednávky na webu TyANO.cz');
		}

		$mail->setHtmlBody($template);
			
		$this->mailSender->send($mail);
	}


	/**
	 * @return OrderGrid
	 */
	protected function createComponentOrderGrid()
	{
		return new OrderGrid($this->orders);
	}

	/**
	 * @param int $productId
	 * @return \Nette\Database\Table\ActiveRow
	 */
	public function getProductImage($productId)
	{
		return $this->products->findOneBy(['id' => $productId])->related('product_image')->order('order DESC')->fetch();
	}
		
	public function calculateDiscountPrice($price, $discount) {
		$valueOfDiscount = ($discount / 100) * $price;
		return $price - $valueOfDiscount;
	}
}