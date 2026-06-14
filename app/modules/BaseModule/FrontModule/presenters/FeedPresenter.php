<?php

namespace CMS\FrontModule\Presenters;

use CMS\Model\ProductManager;

/**
 * Class FeedPresenter
 * @package CMS\FrontModule\Presenters
 */
class FeedPresenter extends BasePresenter
{

    /** @var  \CMS\Model\LocaleManager @inject */
	public $localeManager;

	/** @var ProductManager @inject */
    public $products;

	public function actionHeureka()
	{
		$this->template->productPath = $this->context->parameters['moduleParams']['product']['imagesPath'];

		$this->template->product1 = $this->products->findOneBy(['id' => 3]);
		$this->template->product2 = $this->products->findOneBy(['id' => 4]);
    }

	public function actionAlza()
	{
		$this->template->productPath = $this->context->parameters['moduleParams']['product']['imagesPath'];

		$this->template->product1 = $this->products->findOneBy(['id' => 3]);
		$this->template->product2 = $this->products->findOneBy(['id' => 4]);
		$this->template->product3 = $this->products->findOneBy(['id' => 11]);
		$this->template->product4 = $this->products->findOneBy(['id' => 12]);
		$this->template->product5 = $this->products->findOneBy(['id' => 32]);
		$this->template->product6 = $this->products->findOneBy(['id' => 33]);
    }
    
	public function actionFacebook()
	{
		$this->template->productPath = $this->context->parameters['moduleParams']['product']['imagesPath'];

		$this->template->products = $this->products->findAll()
			->where('active = ?', 1);
	}
}
