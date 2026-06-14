<?php

namespace LZaplata\Comgate;


use Nette\SmartObject;

class CancelPreauth
{

	/** @var Service */
	public $service;

	/** @var \AgmoPaymentsSimpleProtocol */
	public $paymentsProtocol;

	/** @var string */
    public $transId;

	/**
	 * Payment constructor.
	 * @param Service $service
     * @param bool $cancelPayment
	 */
	public function __construct(Service $service)
	{
        $this->service = $service;

		$this->paymentsProtocol = new \AgmoPaymentsSimpleProtocol(
            $this->service->getUrl() . "/cancelPreauth",
			$this->service->getMerchant(),
			$this->service->getSandbox(),
			$this->service->getSecret()
        );
	}

	/**
	 * @param $price
	 * @throws \Exception
	 */
	public function cancelPreauth($transId)
	{
		$this->transId = $transId;

		return $this->paymentsProtocol->cancelPreauth($this->transId);
	}

	/**
	 * @return int
	 */
	public function getPayId()
	{
		return $this->paymentsProtocol->getTransactionId();
	}
}