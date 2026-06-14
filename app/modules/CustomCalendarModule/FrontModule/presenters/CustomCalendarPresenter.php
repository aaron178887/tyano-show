<?php

namespace CMS\FrontModule\Presenters;

use CMS\Common\ImageProvider;
use CMS\Model\CalendarProductManager;
use CMS\Model\OrderManager;
use CMS\Model\ProductManager;
use DateTime;
use Nette\Mail\Message;
use Nette\Utils\Strings;
use Nifty\Form\Form;
use Tracy\Debugger;

/**
 * Class CustomCalendarPresenter
 * @package CMS\FrontModule\Presenters
 */
class CustomCalendarPresenter extends BasePresenter
{

    /** @var CalendarProductManager @inject */
    public $calendarProduct;

    /** @var OrderManager @inject */
    public $orders;

    /** Session $customBasket */
    public $customBasket;

    /** @var @persistent */
    public $calendarId;

    /** @var @persistent */
    public $category;


    public function startup()
	{
		parent::startup();

        if(!$this->calendarId)
        {
            $this->calendarId = 12;
        }

		$this->customBasket = $this->getSession('customBasket');
	}


    public function handleReorder($data) {

        $this->customBasket->products = explode(',', $data);

    }

    public function handleAddProductToCustomBasket($productId) {

        if($productId) {

            if(isset($this->customBasket->products) && sizeof($this->customBasket->products) >= 12) {

                $this->payload->error = 'Již máte vybráno 12 produktů.';

            } else {

                $this->customBasket->products[] = $productId;

            }

        }

    }

    public function handleRemoveCustomBasketProduct($basketIndex) {

        if(isset($this->customBasket->products[$basketIndex])) {

            unset($this->customBasket->products[$basketIndex]);

        }

    }


    public function handleProductDetail($productId) {

        $product = $this->calendarProduct->findAll()->where('id', $productId)->fetch();

        if($product) {

            $httpRequest = $this->getHttpRequest();

            $images = $product->related('calendar_product_image')->order('order DESC'); 
            
            $imageHtml = [];

            foreach($images AS $image) {

                ImageProvider::generateImage($image->name, $this->context->parameters['moduleParams']['calendarProduct']['imagesPath'].'/'.$product->id, '500x500', 'fit');

                $generatedImage = $httpRequest->getUrl()->baseUrl.$this->context->parameters['moduleParams']['calendarProduct']['imagesPath'].'/'.$product->id.'/500x500_fit/'.$image->name;

                $imageHtml[] = '<div class="swiper-slide">
                                    <div class="productPhotos_photo">
                                        <img class="product_image" src="'. $generatedImage .'" alt="" />
                                    </div>
                                </div>';

            }
            
            echo '<div class="configuratorPopup popup">
                    <div class="productDetail productDetail__configurator">
                        <div class="productDetail_info productDetail_info__noButtons">
                            <h1 class="productDetail_title">'. $product->name .'</h1>
                            <div class="productDetail_desc formatted">'. $product->content .'</div>
                            <div class="configuratorAdd">
                                <div class="configuratorAdd_price">'.number_format($product->price, 0, '.', ' ').' Kč</div>
                                <a href="'.$this->link('addProductToCustomBasket!', ['productId' => $product->id]).'" class="configuratorAdd_button button button__golden" type="button">Přidat</a>
                            </div>
                        </div>
                        <div class="productDetail_photo productPhotos productPhotos__border">
                            <div class="swiper productPhotos_swiper" data-count="1">
                                <div class="swiper-container">
                                    <div class="swiper-wrapper">
                                        
                                        '. implode('', $imageHtml) .'
                                        
                                    </div>
                                </div>
                                <div class="swiper-pagination swiper-pagination__gray"></div>
                                <div class="swiper-prev">
                                    <svg class="ico ico__arrow-left swiper-prevArrow">
                                        <use xlink:href="'.$httpRequest->getUrl()->baseUrl.'img/icons.svg#arrow-left"></use>
                                    </svg>
                                </div>
                                <div class="swiper-next">
                                    <svg class="ico ico__arrow-right swiper-nextArrow">
                                        <use xlink:href="'.$httpRequest->getUrl()->baseUrl.'img/icons.svg#arrow-right"></use>
                                    </svg>
                                </div>
                            </div>
                        </div>
                    </div>
                    <span class="popup_close jsPopupClose"></span>
                </div>';

        }
        

        $this->terminate();

    }
    
    /**
	 * @param null $id
	 * @throws \Nette\Application\BadRequestException
	 */
    public function renderDefault($id = null, $includeHistory = false)
	{

        $page = $this->getParameter('page');
        if (!$page)
            $page = 1;

        $products = $this->getProducts($this->category)
            ->order('id DESC');

        $productsCount = (clone $products)->count('*');

        $limit = 12;
        $offset = ($page - 1) * $limit;

        if ($includeHistory) {

            $products->limit($page * $limit);

        } else {
            
            $products->limit($limit, $offset);
        
        }

        if($this->getParameter('fromBasket'))
        {
            $this->customBasket->products = [];

            $this->customBasket->products = array_map(function($value) {
                return $value['id'];
            }, $this->basket->getBasketCustomProducts($this->calendarId));
        }

        $this->template->products = $products;
        $this->template->productsCount = $productsCount;
        $this->template->page = $page;
        $this->template->isLastPage = $limit + $offset >= $productsCount;
        $this->template->calendarProductPath = $this->context->parameters['moduleParams']['calendarProduct']['imagesPath'];
        $this->template->basketProducts = (isset($this->customBasket->products) ? $this->customBasket->products : []);

        if ($this->isAjax()) {
            $this->redrawControl();
        }

    }
    

    public function renderOrder() 
    {
        $basketSum = $this->getBasketSum();

        $this->basket->removeFromBasket($this->calendarId);
		$this->basket->addToBasket($this->calendarId, 1, $basketSum['total_price'], $basketSum['total_price_no_vat'], $this->getCustomBasketProducts());

        $this->redirect('Order:');
    }


    public function getProducts($category = NULL)
    {
        $products = $this->calendarProduct->findAll()->where('active', 1);

        if ($category) {
            $products->where('category', $category);
        }

        return $products;
    }

    public function getBasketProduct($productId) {

        return $this->calendarProduct->findAll()->where('id', $productId)->fetch();

    }
    
    public function getBasketSum() {

        $basketSum = [
            'total_price' => ProductManager::CUSTOM_CALENDAR_PRICE,
            'total_price_no_vat' => ProductManager::CUSTOM_CALENDAR_PRICE_NO_VAT,
        ];

        if(isset($this->customBasket->products)) {

            foreach($this->customBasket->products AS $product) {

                $basketProduct = $this->getBasketProduct($product);

                $basketSum['total_price'] += $basketProduct->price;
                $basketSum['total_price_no_vat'] += $basketProduct->price_no_vat;

            }

        }

        return $basketSum;

    }

    /**
     * @return array
     */
    public function getCustomBasketProducts()
    {
        $basketProducts = [];

        if(isset($this->customBasket->products)) {

            foreach($this->customBasket->products AS $product) {

                $basketProduct = $this->getBasketProduct($product);

                $basketProducts[] = [
                    'id' => $basketProduct->id,
                    'name' => $basketProduct->name,
                    'price' => $basketProduct->price,
                    'price_no_vat' => $basketProduct->price_no_vat,
                ];

            }

        }

        return $basketProducts;
    }

    public function calcPriceWithoutDPH($price, $dph) {

        return round(($price * 100) / (100 + $dph));

    }


}
