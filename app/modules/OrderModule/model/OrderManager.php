<?php

namespace CMS\Model;

use Tracy\Debugger;

/**
 * Class OrderManager
 * @package CMS\Model
 */
class OrderManager extends BaseManager
{

	const STATE_NEW = 0;
	const STATE_APPROVED = 1;
	const STATE_DONE = 2;
	const STATE_STORNO = 3;

	const PAYMENT_PENDING = 0;
	const PAYMENT_PAID = 1;
	const PAYMET_STORNO = 2;

	public static $states = [
		self::STATE_NEW => 'Nová',
		self::STATE_APPROVED => 'Schválená',
		self::STATE_DONE => 'Vyřízená',
		self::STATE_STORNO => 'Stornovaná',
	];

	public static $paymentStates = [
		self::PAYMENT_PENDING => 'čeká na platbu',
		self::PAYMENT_PAID => 'zaplaceno',
		self::PAYMET_STORNO => 'zrušeno',
	];

	const SHIPPING_CP = 0;
	const SHIPPING_PERSONAL = 1;
	
	const PAYMENT_CARD = 3;

	public static $shippings = [
		0 => 'PPL',
		1 => 'Osobní převzetí',
		2 => 'Zásilkovna na výdejní místo',
		3 => 'Zásilkovna na adresu',
		4 => 'Na e-mail'
	];

	public static $payments = [
		0 => 'Převodem na účet',
		1 => 'Na dobírku',
		2 => 'Platba na prodejně',
		3 => 'Platba kartou',
	];

	public static $shippingPrices = [
		0 => ['vat' => 170, 'novat' => 140.5],
		1 => ['vat' => 0, 'novat' => 0],
		2 => ['vat' => 100, 'novat' => 82.64],
		3 => ['vat' => 100, 'novat' => 82.64],
	];

	public static $paymentPrices = [
		0 => ['vat' => 0, 'novat' => 0],
		1 => ['vat' => 60, 'novat' => 49.5],
		2 => ['vat' => 0, 'novat' => 0],
		3 => ['vat' => 0, 'novat' => 0],
	];

	/**
	 * @var string
	 */
	protected $tableName = 'order';

	/**
	 * @param array
	 * @return array
	 */
	public function getShippingPrices($settings)
	{
		return [
			0 => ['vat' => $settings['ppl_price'], 'novat' => $settings['ppl_price_novat']],
			1 => ['vat' => $settings['osobni_prevzeti_price'], 'novat' => $settings['osobni_prevzeti_price_novat']],
			2 => ['vat' => $settings['zasilkovna_price'], 'novat' => $settings['zasilkovna_price_novat']],
			3 => ['vat' => $settings['zasilkovna_address_price'], 'novat' => $settings['zasilkovna_address_price_novat']],
		];
	}

	/**
	 * @param array
	 * @return array
	 */
	public function getPaymentPrices($settings)
	{
		return [
			0 => ['vat' => $settings['prevod_price'], 'novat' => $settings['prevod_price_novat']],
			1 => ['vat' => $settings['dobirka_price'], 'novat' => $settings['dobirka_price_novat']],
			2 => ['vat' => $settings['na_prodejne_price'], 'novat' => $settings['na_prodejne_price_novat']],
			3 => ['vat' => $settings['kartou_price'], 'novat' => $settings['kartou_price_novat']],
		];
	}

	/**
	 * @param $id
	 * @return int
	 */
	public function delete($id)
	{
		$orders = $this->findAll()->where('id', $id);
		$count = count($orders);

		foreach($orders AS $order)
		{
			$order->related('order_product')->delete();
		}

		$orders->delete();

		return $count;
	}
}