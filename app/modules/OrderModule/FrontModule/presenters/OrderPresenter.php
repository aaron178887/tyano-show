<?php

namespace CMS\FrontModule\Presenters;

use CMS\Model\CuponManager;
use CMS\Model\CuponProductManager;
use CMS\Model\OrderManager;
use CMS\Model\OrderProductManager;
use CMS\Model\ProductImageManager;
use CMS\Model\ProductReviewManager;
use Nette\Application\UI\Form;
use Nette\Mail\Message;
use LZaplata\Comgate\Service;
use Nette\Utils\DateTime;
use Nette\Utils\Random;
use Tracy\Debugger;

/**
 * Class OrderPresenter
 * @package CMS\FrontModule\Presenters
 */
class OrderPresenter extends BasePresenter
{
	/** @var OrderManager @inject */
    public $order;

	/** @var OrderProductManager @inject */
    public $orderProduct;

	/** @var ProductImageManager @inject */
    public $productImageManager;

	/** @var ProductReviewManager @inject */
    public $productReview;

	/** @var Service @inject */
	public $comgate;
	
	/** @var CuponManager @inject */
	public $cupons;
	
	/** @var CuponProductManager @inject */
	public $cuponProduct;

	public function actionCheckOrdersToReview()
	{		
		$ordersToReview = $this->order->findAll()
			->where('review_email = ?', 0)
			->where('state = ?', OrderManager::STATE_DONE)
			->WHERE('state_done_date IS NOT NULL')
			->where('DATEDIFF(NOW(), state_done_date) >= 10')
			->order('id');

		foreach($ordersToReview AS $orderToReview)
		{
			$reviewToken = md5($orderToReview->id.'-'.Random::generate(16));

			$template = $this->createTemplate();
			$template->setFile(__DIR__ . '/../templates/mails/review.latte');
			$template->reviewToken = $reviewToken;

			$from = $this->systemSettings->getAdminMail();
			$mail = new Message();
			$mail->setFrom($from)
				->addTo($orderToReview->email)
				//->addBcc('info@webovky123.cz')
				->setSubject('Žádost o recenzi produktů na webu TyANO.cz')
				->setHtmlBody($template);

			$this->mailSender->send($mail);

			$orderToReview->update(['review_email' => 1, 'review_email_date' => new DateTime(), 'review_token' => $reviewToken]);
		}

		$this->terminate();
	}

	public function actionOrderReview()
	{
		$token = $this->getParameter('token');

		$order = $this->order->findOneBy(['review_token' => $token, 'review_done' => 0]);

		if(!$order)
		{
			$this->setView('orderReviewError');
		}

		$this->template->order = $order;
	}

	public function actionOrderReviewOk()
	{

	}

	protected function createComponentReviewForm()
	{
		$form = new Form();

		$form->addSubmit('submit', 'Odeslat recenze');

		$form->onSuccess[] = $this->reviewFormSubmitted;

		return $form;
	}

	public function reviewFormSubmitted($form)
	{
		$data = $form->getHttpData();
		$reviewProducts = [];

		if($data['orderId'])
		{
			$order = $this->order->findOneBy(['id' => $data['orderId']]);

			foreach($data['reviews'] AS $productId => $review)
			{
				if($review)
				{
					$this->productReview->createRow([
						'product_id' => $productId,
						'review' => $review,
						'name' => $order->name,
						'created' => new DateTime(),
					]);

					$reviewProducts[] = $productId;
				}
			}

			if(sizeof($reviewProducts))
			{
				$order->update(['review_done' => 1]);

				$emailTyano = $this->systemSettings->getAdminMail();
				$mail = new Message();
				$mail->setFrom($emailTyano)
					->addTo($emailTyano)
					//->addBcc('info@webovky123.cz')
					->setSubject('Hodnocení produktů na webu Tyano.cz')
					->setHtmlBody('Bylo odesláno hodnocení produktů k objednávce ID '.$order->id);

				$this->mailSender->send($mail);
			}
		}

        $this->redirect('Order:orderReviewOk');
	}

	public function getOrderProductImage($productId)
	{
		$image = $this->productImageManager->findAll()
			->where('product_id', $productId)
			->order('order DESC')
			->limit(1)
			->fetch();

		return $image;
	}


	public function actionStatus()
	{
		$response = $this->comgate->getReturnResponse();

		if ( $response->isOk() ) 
		{
			$payID = $response->getPayId();
			$status = $response->getStatus();
			$order = $this->order->findOneBy(['comgate_id' => $payID]);

			if ( !$order ) 
			{
				echo 'code=0&message=OK';
				$this->terminate();
			}

			if ( $status == 'CANCELLED' ) 
			{
				$order->update([
					'payment_state' => OrderManager::PAYMET_STORNO,
				]);
			
			} 
			else if ( $status == 'PAID' ) 
			{
				$order->update([
					'payment_state' => OrderManager::PAYMENT_PAID,
				]);
			} 
		}

		$this->terminate();
	}

	/**
	 * @param int $orderId
	 * @return PNG
	 */
	public function actionGenerateQRCode($orderId) 
	{
        $order = $this->order->findOneBy(['id' => $orderId]);

		$iban = 'CZ7203000000000284123335';
        $currency = 'CZK';

        $due_date = new DateTime();
        $due_date = $due_date->format('Ymd');

        $variable_symbol = $order->id;
        $order_price = round($order->price + $order->shipping_price + $order->payment_price - $order->discount, 0);

        $payment_info = 'SPD*1.0*ACC:'.$iban.'*AM:'.$order_price.'*CC:'.$currency.'*DT:'.$due_date.'*X-VS:'.$variable_symbol;

		\QRcode::png($payment_info, false, QR_ECLEVEL_L, 4, 2);
    }

	public function actionDefault()
	{
		$this->template->cookieBasketItems = $this->basket->getBasketItems();
		$this->template->productPath = $this->context->parameters['moduleParams']['product']['imagesPath'];
	}

	public function actionDeliveryPayment()
	{
		$this->template->shippingPrices = $this->order->getShippingPrices($this->context->parameters['settings']);
		$this->template->paymentPrices = $this->order->getPaymentPrices($this->context->parameters['settings']);
		$this->template->price = $this->basket->getBasketPrice();
		$this->template->priceNoVat = $this->basket->getBasketPrice(FALSE);
	}

	public function actionOrderOk()
	{
		if (isset($_SESSION['sendOrderData']))
        {
			$this->template->orderID = $_SESSION['sendOrderData'];
			$this->template->order = $this->order->findOneBy(['id' => $_SESSION['sendOrderData']]);
			$this->template->orderProducts = $this->orderProduct->findAll()->where('order_id = ?', $_SESSION['sendOrderData']);
			unset($_SESSION['sendOrderData']);
        }
	}

	protected function createComponentBasketForm()
	{
		$form = new Form();

		$form->addText('cupon_code', 'Kód kupónu');
		
		$form->addSubmit('submit', 'Zvolit dopravu a platbu');
		$form->addSubmit('addCupon', 'Uplatnit kupón');

		$form->onSuccess[] = $this->basketFormSubmitted;

		return $form;
	}

	private function getProductsByCuponId($cuponID)
	{
			$cuponProducts = $this->cuponProduct->findAll()->where('cupon_id', $cuponID)
				->where('product_id IS NOT NULL')
				->fetchPairs('product_id', 'product_id');			

			$cuponCategories = $this->cuponProduct->findAll()->where('cupon_id', $cuponID)
				->where('category_id IS NOT NULL')
				->fetchPairs('category_id', 'category_id');					

			$cuponProductCategories =$this->products->findAll()->where("category_id", $cuponCategories)
				->fetchPairs('id', 'id');

			return array_merge($cuponProducts,$cuponProductCategories);		
	}

	public function basketFormSubmitted($form)
	{
		$data = $form->getHttpData();

		if($form['addCupon']->isSubmittedBy()){
			
			$cupon = $this->cupons->findAll()->where('code' , $data['cupon_code'])->select('*')->limit(1)->fetch();

			$currentDateTime = new DateTime();

			if( !$cupon || !($cupon['from'] <= $currentDateTime && $cupon['to'] >= $currentDateTime) ) {
				$form->addError('Zadaný kupón je neplatný.');
				return;
			}

			$cuponProducts = $this->getProductsByCuponId($cupon['id']);

			if( !$this->isCuponProductInBasket($this->basket->getBasketItems(), $cuponProducts )){
				$form->addError('V košíku zatím nemáte produkty, na které lze uplatnit slevový kód.');
				return;
			}

			$cuponDiscount['cupon'] = $cupon->toArray();
			$cuponDiscount['cuponProducts'] = $cuponProducts;

			$cuponDiscountJSON = json_encode($cuponDiscount);
			
			$expirationTime = $cupon['to']->diff($currentDateTime);
			$expiorationSecTime = $expirationTime->s + ($expirationTime->i * 60) + ($expirationTime->h * 3600);
			
			setcookie('cupon_discount', $cuponDiscountJSON, time() + ($expiorationSecTime), "/");
			$_COOKIE['cupon_discount'] = $cuponDiscountJSON;

			foreach($data AS $id => $amount) {
				if($amount > 0)
					$this->basket->recountBasket($id, $amount);
				else
					$this->basket->removeFromBasket($id);
			}
			
			$this->flashMessage('Zadaný kód byl aktivován. V košíku byla uplatněna sleva na vybrané produkty.');
			$this->redirect('this');

		} else {

			foreach($data AS $id => $amount) {
				if($amount > 0)
					$this->basket->recountBasket($id, $amount);
				else
					$this->basket->removeFromBasket($id);
			}
			
			$this->redirect('Order:deliveryPayment');
		}

	}

	protected function createComponentDeliveryPaymentForm()
	{
		$form = new Form();

		//DELIVERY
		$form->addText('delivery_name', 'Jméno a příjmení')
			->setRequired('Zadejte vaše jméno a příjmení.');
		
		$form->addText('delivery_email', 'E-mail')
			->setRequired('Zadejte vaši e-mailovou adresu.')
			->addRule(Form::EMAIL, 'Zadejte vaši e-mailovou adresu v platném formátu.');

		$form->addText('delivery_phone', 'Telefon')
			->setRequired('Zadejte váš telefon.');
			
		$form->addText('delivery_street', 'Ulice a číslo popisné')
			->setRequired('Zadejte ulici a číslo popisné v dodacích udajích.');
			
		$form->addText('delivery_city', 'Město')
			->setRequired('Zadejte město v dodacích udajích.');
			
		$form->addText('delivery_zip', 'PSČ')
			->setRequired('Zadejte PSČ v dodacích údajích.');
		//DELIVERY

		//INVOICE
		$form->addText('invoice_company', 'Název firmy');
		$form->addText('invoice_street', 'Ulice a číslo popisné');
		$form->addText('invoice_city', 'Město');
		$form->addText('invoice_zip', 'PSČ');
		$form->addText('invoice_ic', 'IČ');
		$form->addText('invoice_dic', 'DIČ');
		//INVOICE

		//GENERAL
		$form->addTextArea('message', 'Poznámka');

		$form->addCheckbox('conditions1')
			->setRequired('Zadejte souhlas s Všeobecnými obchodními podmínkami');

		$form->addCheckbox('conditions2')
			->setRequired('Zadejte souhlas se zpracováním osobních údajů');
		//GENERAL

		//ZASILKOVNA
		$form->addHidden('zasilkovna_name')
            ->setAttribute('class', 'packeta-selector-branch-name');

        $form->addHidden('zasilkovna_id')
            ->setAttribute('class', 'packeta-selector-branch-id');
		//ZASILKOVNA

		$form->addSubmit('submit', 'Objednat s povinností platby');

		$form->onSuccess[] = $this->deliveryPaymentFormSubmitted;

		return $form;
	}

	public function deliveryPaymentFormSubmitted($form)
	{
		$values = $form->getValues();
		$data = $form->getHttpData();

		$shippingPrices = $this->order->getShippingPrices($this->context->parameters['settings']);
		$paymentPrices = $this->order->getPaymentPrices($this->context->parameters['settings']);

		$order = $this->order->createRow([
			'name' => $values['delivery_name'],
			'phone' => $values['delivery_phone'],
			'email' => $values['delivery_email'],
			'street' => $values['delivery_street'],
			'city' => $values['delivery_city'],
			'zipcode' => $values['delivery_zip'],
			'submitted' => new DateTime(),
			'note' => $values['message'],
			'state' => OrderManager::STATE_NEW,
			'price' => $this->basket->getBasketPrice(),
			'price_no_vat' => $this->basket->getBasketPrice(false),
			'shipping' => $data['shipping'],
			'payment' => $data['payment'],
			'shipping_price' => $shippingPrices[$data['shipping']]['vat'],
			'shipping_price_no_vat' => $shippingPrices[$data['shipping']]['novat'],
			'payment_price' => $paymentPrices[$data['payment']]['vat'],
			'payment_price_no_vat' => $paymentPrices[$data['payment']]['novat'],
			'zasilkovna_name' => ($values['zasilkovna_name'] ? $values['zasilkovna_name'] : NULL),
			'zasilkovna_id' => ($values['zasilkovna_id'] ? $values['zasilkovna_id'] : NULL),
			'invoice_company' => ($values['invoice_company'] ? $values['invoice_company'] : NULL),
			'invoice_street' => ($values['invoice_street'] ? $values['invoice_street'] : NULL),
			'invoice_city' => ($values['invoice_city'] ? $values['invoice_city'] : NULL),
			'invoice_zipcode' => ($values['invoice_zip'] ? $values['invoice_zip'] : NULL),
			'invoice_ic' => ($values['invoice_ic'] ? $values['invoice_ic'] : NULL),
			'invoice_dic' => ($values['invoice_dic'] ? $values['invoice_dic'] : NULL),
		]);

		$cookieBasketItems = $this->basket->getBasketItems();
		$products = $this->getBasketItems();

		if(isset($_COOKIE['cupon_discount'])){
			$cuponDiscount = json_decode($_COOKIE['cupon_discount'], true);
		}

		foreach($products AS $product)
		{

			$discount = null;
			if(isset($cuponDiscount['cuponProducts']) && in_array($product->id, $cuponDiscount['cuponProducts'])){
				$discount = $cuponDiscount['cupon']['value'];
			};

			$this->orderProduct->createRow([
				'order_id' => $order->id,
				'product_id' => $product->id,
				'name' => $product->name,
				'price' => $product->price,
				'price_no_vat' => $product->price_no_vat,
				'amount' => $cookieBasketItems[$product->id]['amount'],
				'discount' => $discount,
				'custom_products' => (isset($cookieBasketItems[$product->id]['customProducts']) ? json_encode($cookieBasketItems[$product->id]['customProducts']) : ''),
			]);
		}
		

		$template = $this->createTemplate();
		$template->setFile(__DIR__ . '/../templates/mails/orderNew.latte');
        $template->order = $order;
        $template->shipping = (isset($data['shipping']) ? OrderManager::$shippings[$data['shipping']] : '');
        $template->shippingPrice = $order['shipping_price'];
        $template->shippingPriceNoVat = $order['shipping_price_no_vat'];
        $template->payment = (isset($data['payment']) ? OrderManager::$payments[$data['payment']] : '');
        $template->paymentPrice = $order['payment_price'];
        $template->paymentPriceNoVat = $order['payment_price_no_vat'];
		$template->products = $this->orderProduct->findAll()->where('order_id = ?', $order->id);
		$template->cuponDiscount = isset($_COOKIE['cupon_discount']) ? $cuponDiscount : false;
		$template->productPath = $this->context->parameters['moduleParams']['product']['imagesPath'];

		$httpRequest = $this->getHttpRequest();
		$httpRequest->getUrl()->baseUrl;

        $from = $this->systemSettings->getAdminMail();
		$mail = new Message();
		
		$mail->setFrom($from)
			->addTo($values['delivery_email'])
			->addBcc($from)
			//->addBcc('info@webovky123.cz')
			->setSubject('Přijetí objednávky na webu TyANO.cz')
			->setHtmlBody($template)
			->addAttachment($this->context->parameters['moduleParams']['page']['generalTermsPath']. '/vseobecne-obchodni-podminky.pdf');

        $this->mailSender->send($mail);
        $this->smartEmailingSubscriber->send("order", $values['delivery_email'], $values['delivery_name']);

        $_SESSION['sendOrderData'] = $order->id;

		$this->basket->emptyBasket();
		unset($_COOKIE['cupon_discount']);
		setcookie('cupon_discount', NULL , time() - 3600, "/");

		if($data['payment'] == OrderManager::PAYMENT_CARD)
		{
			$price = $order->price + $order->shipping_price + $order->payment_price;
			$orderId = $order->id;

			$payment = $this->comgate->createPayment($price, $orderId, $values['delivery_email'], $values['delivery_name']);
			$payID = $payment->getPayId();
			$order->update([
				'comgate_id' => $payID,
			]);

			$response = $payment->send();

			$order->update([
				'comgate_url' => $response->getRedirectUrl(),
			]);

			$this->sendResponse($response->getRedirectResponse());
		}
		else
		{
			$this->redirect('Order:orderOk');
		}
		
	}


	/**
	 * @return \Nette\Database\Table\Selection
	 */
	public function getBasketItems()
	{
		$cookieBasketItems = $this->basket->getBasketItems();

		return $this->products->findAll()->where('id IN ?', array_keys($cookieBasketItems));
	}

	/**
	 * @return array
	 */
	public function getCookieBasketItems()
	{
		return $this->basket->getBasketItems();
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

	public function isCuponProductInBasket($basket, $cuponProducts) {
		if(isset($cuponProducts))
		{
			foreach($basket as $id => $item){
				if(in_array($id, $cuponProducts)){
					return true;
				}
			}
			return false;
		}
	}
}