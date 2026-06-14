<?php

namespace CMS\FrontModule\Presenters;

use Tracy\Debugger;

/**
 * Class ErrorPresenter
 * @package CMS\FrontModule\Presenters
 */
class ErrorPresenter extends BasePresenter
{

	/**
	 * @param $exception
	 * @throws \Nette\Application\AbortException
	 */
	public function renderDefault($exception)
	{
		$this->template->message = $exception->getMessage();

		if ( $this->isAjax() ) {
			$this->payload->error = true;
			$this->terminate();

		} elseif ( $exception instanceof \Nette\Application\BadRequestException ) {
			$code = $exception->getCode();
			$this->setView('4xx');
			$this->template->code = $code;
			Debugger::log("HTTP code $code: {$exception->getMessage()} in {$exception->getFile()}:{$exception->getLine()}", 'access');

		} else {
			$this->setView('500');
			Debugger::log($exception, Debugger::ERROR);
		}
	}
}
