<?php

namespace CMS\FrontModule\Presenters;

use CMS\Model\OrderProductManager;
use CMS\Model\ProductManager;
use CMS\Model\ProductReviewManager;
use Nifty\Form\Form;
use CMS\Model\OrderManager;
use Nette\Utils\DateTime;
use Nette\Mail\SendmailMailer;
use Nette\Mail\Message;
use Tracy\Debugger;
use LZaplata\Comgate\Service;

/**
 * Class ProductPresenter
 * @package CMS\FrontModule\Presenters
 */
class ProductPresenter extends BasePresenter
{

    /** @var ProductManager @inject */
    public $products;

    /** @var ProductReviewManager @inject */
    public $review;

    /** @var OrderManager @inject */
    public $orders;

    /** @var OrderProductManager @inject */
    public $orderProduct;

    /**
	 * @var string
	 */
    protected $content;

    /** @var Service @inject */
	public $comgate;

    /**
	 * @param $id
	 * @throws \Nette\Application\BadRequestException
	 */
    public function actionList($id = null, $includeHistory = false) 
    {
        $category = $this->productCategories->findOneBy(['slug' => $id]);

        $page = $this->getParameter('page');
        if (!$page)
            $page = 1;

        $products = $this->products->findAll()
            ->where('active', true)
            ->order('name ASC');

        if($category->id)
        {
            $products->where('category_id', $category->id);
        }

        $productsCount = (clone $products)->count('*');

        $limit = 12;
        $offset = ($page - 1) * $limit;

        if ($includeHistory) {

            $products->limit($page * $limit);

        } else {
            
            $products->limit($limit, $offset);
        
        }

        $this->template->category = $category;
        $this->template->products = $products;
        $this->template->productsCount = $productsCount;
        $this->template->page = $page;
        $this->template->isLastPage = $limit + $offset >= $productsCount;

        if ($this->isAjax()) {
            $this->redrawControl();
        }
    }

    /**
	 * @param null $id
	 * @throws \Nette\Application\BadRequestException
	 */
    public function actionDefault($id = null)
    {
        if ($id) 
        {
            $slugCol = $this->localeManager->getColumnName('slug');
            $product = $this->products->findAll()
                ->where("$slugCol = ? OR slug = ?", $id, $id)
                ->where(['active' => true])
                ->fetch();

            if (!$product)
                throw new \Nette\Application\BadRequestException('Produkt nebyl nalezen.');

            $this->content = $this->columnTranslator->transCol($product, 'content');
            $this->template->product = $product;
            $this->template->reviews = $this->review->findAll()
                ->where('product_id = ?', $product->id)
                ->where('active = ?', 1)
                ->order('RAND()')
                ->limit(5);

            if($product->category_id === 11)
            {
                $this['orderForm']['product_id']->setValue($product->id);

                if(!$product->simple_order) {
                    
                    $this['orderForm']['shipping']
                        ->setRequired(true)
                        ->addRule(Form::FILLED, 'Vyberte způsob doručení');

                }
            }

            $this->doResourceRoutine($product);
        }
        else 
        {
            throw new \Nette\Application\BadRequestException('Produkt nebyl nalezen.');
        }
    }

    public function calcPriceWithoutDPH($price, $dph) {

        return round(($price * 100) / (100 + $dph));

    }

    protected function isProductInDiscount($product_id) {

        $discountProducts = [];

        if(in_array($product_id, $discountProducts)) {

            return true;

        } else {

            return false;

        }
            
    }

    protected function createComponentOrderForm()
    {
        $form = new Form;

        $form->addText('name', 'Jméno')
        ->setRequired(true)
        ->addRule(Form::FILLED, 'Zadejte Vaše jméno');

        $form->addText('phone', 'Telefon')
            ->setRequired(true)
            ->addRule(Form::FILLED, 'Zadejte Váš telefon');

        $form->addText('email', 'E-mail')
            ->setRequired(true)
            ->addRule(Form::EMAIL, 'Zadejte Váš email');

        $form->addTextArea('note', 'Poznámka');
        
        $form->addRadioList('shipping', null, OrderManager::$shippings);
        $form->addRadioList('payment', null, OrderManager::$payments);

        $form->addCheckbox('data')
            ->setOmitted()
            ->addRule(Form::FILLED, 'Musíte souhlasit se zpracováním osobních údajů.');

        $form->addCheckbox('rules')
            ->setOmitted()
            ->addRule(Form::FILLED, 'Musíte souhlasit s Všeobecnými obchodními podmínkami.');

        $form->addText('antispam', "Vyplňte 'nospam'")
			->setRequired("Vyplňte 'nospam'")
			->addRule(Form::EQUAL, "Vyplňte 'nospam'", 'nospam');

        $form->addText('count');

        $form->addHidden('zasilkovna_name')
            ->setAttribute('class', 'packeta-selector-branch-name');

        $form->addHidden('zasilkovna_id')
            ->setAttribute('class', 'packeta-selector-branch-id');

        $form->addHidden('product_id');

        $form->addSubmit('send', 'Odeslat');

        $form->onSuccess[] = $this->orderFormSubmitted;

        return $form;
    }

    public function orderFormSubmitted($form)
    {
        $values = (array) $form->getValues();

        unset($values['antispam']);

        if($this->isProductInDiscount($values['product_id'])) {
            
            $values['discount'] = 350;
            $values['discount_no_vat'] = 289;
        
        } else {

            $values['discount'] = 0;
            $values['discount_no_vat'] = 0;
            
        }

        $product = $this->products->findOneBy(['id' => $values['product_id']]);

        if ( !$product ) {
            $this->flashMessage('Zvolený produkt nelze objednat', 'error');
            $this->redirect('this');
        }

        if($product->simple_order) {

            $values['price'] = 0;
            $values['count'] = 0;
            unset($values['shipping']);
            unset($values['payment']);

        } else {

            $values['payment_price'] = OrderManager::$paymentPrices[$values['payment']]['vat'];
            $values['payment_price_no_vat'] = OrderManager::$paymentPrices[$values['payment']]['novat'];

            if($values['shipping'] == 0) {

                $values['shipping_price'] = $product->shipping_ppl;
                $values['shipping_price_no_vat'] = $product->shipping_ppl_no_vat;

            } elseif($values['shipping'] == 2) {

                $values['shipping_price'] = $product->shipping_zasilkovna;
                $values['shipping_price_no_vat'] = $product->shipping_zasilkovna_no_vat;

            } else {

                $values['shipping_price'] = 0;
                $values['shipping_price_no_vat'] = 0;

            }

        }

        $values['price'] = $product->price * $values['count'];
        $values['price_no_vat'] = $product->price_no_vat * $values['count'];
        $values['discount'] = $values['discount'] * $values['count'];
        $values['discount_no_vat'] = $values['discount_no_vat'] * $values['count'];
        $values['product_name'] = $product->name;
        $values['submitted'] = new DateTime();
        $values['state'] = OrderManager::STATE_NEW;

        $order = $this->orders->createRow($values);
        $this->orderProduct->createRow([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'name' => $product->name,
            'price' => $product->price,
            'price_no_vat' => $product->price_no_vat,
            'amount' => $order->count,
            'custom_products' => '[]',
        ]);
        $_SESSION['sendOrderData'] = $order->toArray();

        $template = $this->createTemplate();
		$template->setFile(__DIR__ . '/../templates/mails/order.latte');
        $template->order = $order;
        $template->shipping = (isset($values['shipping']) ? OrderManager::$shippings[$order['shipping']] : '');
        $template->shippingPrice = $order['shipping_price'];
        $template->shippingPriceNoVat = $order['shipping_price_no_vat'];
        $template->payment = (isset($values['payment']) ? OrderManager::$payments[$order['payment']] : '');
        $template->paymentPrice = $order['payment_price'];
        $template->paymentPriceNoVat = $order['payment_price_no_vat'];

        $from = $this->systemSettings->getAdminSender();
		$mail = new Message();
		$mail->setFrom($from)
            ->addTo($values['email'])
            ->addBcc($from)
			->setSubject('Přijetí objednávky na webu TyANO.cz')
			->setHtmlBody($template);

        $this->mailSender->send($mail);

        if($values['payment'] == OrderManager::PAYMENT_CARD)
		{
			$price = $order->price + $order->shipping_price + $order->payment_price;
			$orderId = $order->id;

			$payment = $this->comgate->createPayment($price, $orderId, $values['email'], $values['name']);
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
			$this->flashMessage('Objednávka byla úspěšně odeslána.', 'productForm');
            $this->redirect('this#productForm');
		}
    }
    /**
	 * @param int $productId
	 * @return \Nette\Database\Table\ActiveRow
	 */
	public function getProductImage($productId)
	{
		return $this->products->findOneBy(['id' => $productId])->related('product_image')->order('order DESC')->fetch();
	}

}