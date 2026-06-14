<?php

namespace LZaplata\Comgate;


use Nette\SmartObject;

class CapturePreauth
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
            $this->service->getUrl() . "/capturePreauth",
			$this->service->getMerchant(),
			$this->service->getSandbox(),
			$this->service->getSecret()
        );
	}

	/**
	 * @param $price
	 * @throws \Exception
	 */
	public function capturePreauth($transId)
	{
		$this->transId = $transId;

		$this->paymentsProtocol->capturePreauth($this->transId);
	}

	/**
	 * @return int
	 */
	public function getPayId()
	{
		return $this->paymentsProtocol->getTransactionId();
	}
}