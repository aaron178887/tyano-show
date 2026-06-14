<?php

namespace CMS\Common;

use CMS\Model\CuponProductManager;
use Tracy\Debugger;

/**
 * Class Basket
 * @package CMS\Common
 */
class Basket
{
	public function __construct()
	{
		//Debugger::dump(json_decode($_COOKIE['basket']));
	}

	/**
	 * @return array
	 */
	public function getBasketItems()
	{
		$basketItems = [];

		if(isset($_COOKIE['basket']))
		{
			$basketItems = $this->getBasketContent($_COOKIE['basket']);
		}

		if(!isset($_COOKIE['cupon_discount'])) {
			foreach ($basketItems as $index => $item) {
				if( isset($item['addedByCupon']) ? $item['addedByCupon'] : false) {
					unset($basketItems[$index]);
				}
			}
		}

		return $basketItems;
	}

	/**
	 * @param int $id
	 * 
	 * @return array
	 */
	public function getBasketCustomProducts($id)
	{
		$customProducts = [];

		if(isset($_COOKIE['basket']))
		{
			$basketItems = $this->getBasketContent($_COOKIE['basket']);

			if(isset($basketItems[$id]['customProducts']))
			{
				$customProducts = $basketItems[$id]['customProducts'];
			}
		}

		return $customProducts;
	}

	/**
	 * @param int $id
	 * @param int $amount
	 */
	public function recountBasket($id, $amount)
	{
		if(isset($_COOKIE['basket']))
		{
			$basketContent = $this->getBasketContent($_COOKIE['basket']);

			if(isset($basketContent[$id]))
			{
				$basketContent[$id]['amount'] = $amount;

				$basketContent = json_encode($basketContent);

				setcookie('basket', $basketContent , time() + (86400 * 30), "/");
				$_COOKIE['basket'] = $basketContent ;
			}
		}
	}

	/**
	 * @param int $id
	 */
	public function removeFromBasket($id)
	{
		if(isset($_COOKIE['basket']))
		{
			$basketContent = $this->getBasketContent($_COOKIE['basket']);

			if(isset($basketContent[$id]))
			{
				unset($basketContent[$id]);

				$basketContent = json_encode($basketContent);

				setcookie('basket', $basketContent , time() + (86400 * 30), "/");
				$_COOKIE['basket'] = $basketContent;
			}
		}
	}

	/**
	 * @param int $id
	 * @param int $amount
	 * @param float $price  
	 * @param array $customProducts
	 */
	public function addToBasket($id, $amount, $price, $price_no_vat, $customProducts = [])
	{
		$item = [
			$id => [
				'amount' => $amount,
				'price' => $price,
				'price_no_vat' => $price_no_vat,
				'customProducts' => $customProducts
			]
		];
		

		$this->setBasketCookie($item);
	}

	public function emptyBasket()
	{
		unset($_COOKIE['basket']);
		setcookie('basket', NULL , time() - 3600, "/");
	}

	/**
	 * @return int
	 */
	public function getBasketAmount()
	{
		$amount = 0;

		if(isset($_COOKIE['basket']))
		{
			$basketContent = $this->getBasketContent($_COOKIE['basket']);
			$amount = 0;

			foreach($basketContent AS $item)
			{
				$amount += $item['amount'];
			}
		}
		
		return $amount;
	}

	/**
	 * @return decimal
	 */
	public function getBasketPrice($withVat = TRUE)
	{
		$price = 0;

		if(isset($_COOKIE['basket']))
		{
			if(isset($_COOKIE['cupon_discount'])) {
				$cuponDiscount = json_decode($_COOKIE['cupon_discount'], true);
				
				$basketContent = $this->getBasketContent($_COOKIE['basket']);
				$price = 0;
				
				foreach($basketContent AS $id => $item)
				{
					if(in_array($id, $cuponDiscount['cuponProducts'])){
						$discountPrice = $this->calculateDiscountPrice($item['price'], $cuponDiscount['cupon']['value']);
						$discountPriceNoVat = $this->calculateDiscountPrice($item['price_no_vat'], $cuponDiscount['cupon']['value']);
						$price += ($withVat ? $discountPrice : $discountPriceNoVat) * $item['amount'];
					} else {
						$price += ($withVat ? $item['price'] : $item['price_no_vat']) * $item['amount'];
					}
				}
			} else {
				$basketContent = $this->getBasketContent($_COOKIE['basket']);
				$price = 0;

				foreach($basketContent AS $item)
				{
					$price += ($withVat ? $item['price'] : $item['price_no_vat']) * $item['amount'];
				}
			}
		}
		
		return $price;
	}

	/**
	 * @var array $item
	 */
	private function setBasketCookie($item)
	{
		if(isset($_COOKIE['basket']))
		{
			$basketContent = $this->getBasketContent($_COOKIE['basket']);

			$itemId = array_keys($item)[0];

			if(isset($basketContent[$itemId]))
			{
				$basketContent[$itemId]['amount'] += $item[$itemId]['amount'];
			}
			else 
			{
				$basketContent += $item;
			}
		}
		else
		{
			$basketContent = $item;
		}

		$basketContent = json_encode($basketContent);

		setcookie('basket', $basketContent, time() + (86400 * 30), "/");
		$_COOKIE['basket'] = $basketContent;
	}

	private function getBasketContent($basket)
	{
		return json_decode($basket, true);
	}
	
	public function calculateDiscountPrice($price, $discount) {
		$valueOfDiscount = ($discount / 100) * $price;
		return $price - $valueOfDiscount;
	}
}