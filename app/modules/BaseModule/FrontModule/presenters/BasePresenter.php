<?php

namespace CMS\FrontModule\Presenters;

use CMS\Common\Basket;
use CMS\FrontModule\Components\Analytics;
use CMS\FrontModule\Components\IMenuFactory;
use CMS\Model\SlideManager;
use CMS\Model\SizeManager;
use CMS\Model\NewsManager;
use CMS\Model\PageManager;
use CMS\Model\ProductCategoryManager;
use CMS\Model\SystemSettingsManager;
use Nette\Application\UI\Form;
use Nette\Mail\Message;
use CMS\Model\FavoriteManager;
use CMS\Model\FavoriteCatalogueManager;
use CMS\Model\CatalogueManager;
use CMS\Model\ProductManager;
use ReCaptchaService;
use Mpdf\Mpdf;

/**
 * @property-read \Nette\Bridges\ApplicationLatte\Template|\stdClass $template
 */
abstract class BasePresenter extends SimpleBasePresenter
{
	/** @persistent */
	public $locale;

	/** @var  \CMS\Model\LocaleManager @inject */
	public $localeManager;

	/** @var \Kdyby\Translation\Translator @inject */
	public $translator;

	/** @var  \CMS\Common\ColumnTranslator @inject */
	public $columnTranslator;

	/** @var  IMenuFactory @inject */
	public $menuFactory;

	/** @var SystemSettingsManager @inject */
	public $systemSettings;

	/** @var CatalogueManager @inject */
	public $catalogue;

	/** @var ProductManager @inject */
	public $products;

	/** @var ProductCategoryManager @inject */
	public $productCategories;

	/** @var SlideManager @inject */
	public $slides;

	/** @var SizeManager @inject */
	public $sizes;

	/** @var PageManager @inject */
	public $pages;

	/** @var NewsManager @inject */
	public $news;

	/** @var FavoriteManager @inject */
	public $lists;

	/** @var FavoriteCatalogueManager @inject */
	public $favoriteProducts;

	/** @var SessionSection */
	public $favoritesSection;

	/** @var  SessionSection */
	public $cabinSection;

	/** @var \CMS\Model\MailSender @inject */
	public $mailSender;

	/** @var \CMS\Model\SmartEmailingSubscriber @inject */
	public $smartEmailingSubscriber;

	/** @var \CMS\Common\Basket */
	public $basket;

	/** @var ReCaptchaService @inject */
	public $reCaptchaService;


	/**
	 * @throws \Exception
	 */
	public function startup()
	{
		parent::startup();

		$this->template->mainPageLink = $this->getMainPageLink();
		$this->template->siteName = $this->context->parameters['settings']['name'];
		$this->template->keywords = $this->context->parameters['settings']['keywords'];
		$this->template->siteDescription = $this->context->parameters['settings']['description'];
		$this->template->description = $this->context->parameters['settings']['description'];

		$this->setResourceSlugs(null);

		$this->favoritesSection = $this->session->getSection('favorites');
		$this->cabinSection = $this->session->getSection('cabin');

		if ( !isset($this->favoritesSection->products) ) 
		{
			$this->favoritesSection->products = [];
		}

		if ( !isset($this->cabinSection->products) ) 
		{
			$this->cabinSection->products = [];
		}

		$httpRequest = $this->getHttpRequest();
		$this->template->absoluteUrl = $httpRequest->getUrl()->baseUrl . substr($httpRequest->getUrl()->path,1);

		$this->template->pageTrendList = $this->pages->findAllRaw()
            ->where("trend_id IS NOT NULL")
            ->fetchPairs('trend_id','slug');


		$this->basket = new Basket();
	}

	public function handleAddToBasket($productId)
	{
		$product = $this->products->findOneBy(['id' => $productId]);

		$this->basket->addToBasket($productId, 1, $product->price, $product->price_no_vat);

		$this->payload->product = ['id' => $productId, 'name' => $product->name, 'price' => $product->price];

		$this->redrawControl('basketAmount');
	}

	public function handleRemoveFromBasket($productId)
	{
		$this->basket->removeFromBasket($productId);

		$this->redrawControl('basketContent');
		$this->redrawControl('basketAmount');
	}

	public function handleRecountBasket($productId, $amount)
	{
		if($amount > 0)
		{
			$this->basket->recountBasket($productId, $amount);
		}
		else
		{
			$this->basket->removeFromBasket($productId);
		}

		$this->redrawControl('basketContent');
		$this->redrawControl('basketAmount');
	}

	public function getBasketAmount()
	{
		return $this->basket->getBasketAmount();
	}

	public function handleLogout()
	{
		$this->user->logout();
		$this->flashMessage('Odhlášení proběhlo úspěšně', 'success');
		$this->redirect('this');
	}

	protected function saveList($data)
	{
		$values = [
			'name' => $data['name'],
			'email' => $data['email'],
		];

		if ( isset($data['message']) ) {
			$values['message'] = $data['message'];
		}

		$list = $this->lists->findOneBy(['email' => $values['email']]);

		if ( !$list ) {
			$list = $this->lists->createRow($values);

			foreach ( $this->favoritesSection->products as $productID ) {
				$this->favoriteProducts->createRow([
					'favorite_id' => $list->id,
					'catalogue_id' => $productID,
					'rating_avg' => 0,
					'rating_count' => 0,
				]);
			}
		}
		else {
			$list->update($values);

			foreach ( $this->favoritesSection->products as $productID ) {
				if ( !$list->related('favorite_catalogue')->where('catalogue_id', $productID)->fetch() ) {
					$this->favoriteProducts->createRow([
						'favorite_id' => $list->id,
						'catalogue_id' => $productID,
						'rating_avg' => 0,
						'rating_count' => 0,
					]);
				}
			}

			foreach ( $list->related('favorite_catalogue') as $favoriteProduct ) {
				if ( !in_array($favoriteProduct->catalogue_id, $this->favoritesSection->products) ) {
					$favoriteProduct->delete();
				}
			}
		}

		return $list;
	}

	public function handleFavorites($productID)
	{
		$product = $this->catalogue->findOneBy(['id' => $productID]);

		if  ( !$product ) {
			$this->redirect('this');
		}

		if ( !in_array($productID, $this->favoritesSection->products) ) {
			$this->favoritesSection->products[] = $productID;
		}
		else {
			$key = array_search($productID, $this->favoritesSection->products);
			unset($this->favoritesSection->products[$key]);
		}

		if ( $this->favoritesSection->email ) {
			$this->saveList([
				'email' => $this->favoritesSection->email,
				'name' => $this->favoritesSection->name,
			]);
		}

		if ( $this->isAjax() ) {
			$this->redrawControl();
		}
		else {
			$this->redirect('this');
		}
	}

	public function handleCabin($productID)
	{
		$product = $this->catalogue->findOneBy(['id' => $productID]);

		if  ( !$product ) {
			$this->redirect('this');
		}

		if ( !in_array($productID, $this->cabinSection->products) ) {
			$this->cabinSection->products[] = $productID;
		}

		$this->redirect('Cabin:default');
	}

	public function isFavorite($productID)
	{
		return in_array($productID, $this->favoritesSection->products);
	}

	/**
	 * @return null|string
	 */
	public function getMainPageLink()
	{
		$mainPage = $this->context->parameters['mainPage'];
		if ( isset($mainPage['presenter']) )
			$mainPageLink = $this->link($mainPage['presenter'] . ':' . $mainPage['action'], $mainPage['id']);
		else
			$mainPageLink = null;

		return $mainPageLink;
	}

	/**
	 * @return bool
	 */
	public function isMainPage()
	{
		$mainPage = $this->context->parameters['mainPage'];
		if ( !isset($mainPage['presenter']) )
			return false;

		return $this->isLinkCurrent($mainPage['presenter'] . ':' . $mainPage['action'], $mainPage['id']);
	}

	/**
	 * @return bool
	 */
	protected function redirectToMainPage()
	{
		$mainPage = $this->context->parameters['mainPage'];
		if ( !isset($mainPage['presenter']) )
			return false;

		$this->redirect($mainPage['presenter'] . ':' . $mainPage['action'], $mainPage['id']);
	}

	/**
	 * @return array
	 */
	public function formatLayoutTemplateFiles()
	{
		$dir = $this->context->parameters['template']['path'];

		return [
			$dir . '/@layout.latte',
			$this->context->parameters['COMMON_DIR'] . '/templateNotFound.latte',
		];
	}

	/**
	 * @return array
	 */
	public function formatTemplateFiles()
	{
		$name = $this->getName();
		$presenter = substr($name, strrpos(':' . $name, ':'));
		$module = basename(dirname(dirname(dirname($this->getReflection()->getFileName()))));
		$dir = $this->context->parameters['template']['path'];

		return [
			$dir . '/modules/' . $module . '/' . $presenter . '/' . $this->view . '.latte',
			$this->context->parameters['COMMON_DIR'] . '/templateNotFound.latte',
		];
	}

	/**
	 * @throws \Exception
	 */
	public function beforeRender()
	{
		$this->addComponent($this->menuFactory->create(0), 'menu');
		$this->template->menu = $this['menu'];

		$this->addComponent($this->menuFactory->create(1), 'footerMenu');
		$this->template->footerMenu = $this['footerMenu'];

		$this->template->cataloguePath = $this->context->parameters['moduleParams']['catalogue']['imagesPath'];
		$this->template->slidePath = $this->context->parameters['moduleParams']['slide']['imagePath'];
		$this->template->slideProductPath = $this->context->parameters['moduleParams']['slide']['imageProductPath'];
		$this->template->productPath = $this->context->parameters['moduleParams']['product']['imagesPath'];

		$this->template->news = $this->news->findAll()
			->where('active', true)
			->where('hp', true)
			->where('published <= ?', new \Nette\Utils\DateTime())
			->order('published DESC')
			->limit(4);
		$this->template->newsPath = $this->context->parameters['moduleParams']['news']['imagesPath'];

		$this->template->sizes = $this->sizes->findAll()->order('name ASC')->where('weddingDress', 1);
		$this->template->sizesEveningDress = $this->sizes->findAll()->order('name ASC')->where('eveningDress', 1);
		$this->template->sizesWeddingDressTailored = $this->sizes->findAll()->order('name ASC')->where('weddingDressTailored', 1);

		if($this->isMainPage)
		{
			$this->template->slides = $this->slides->findAll()->order('order ASC');

			$this->template->hpWeddingDress = $this->catalogue->findAll()
				->where('active', true)
				->where('category', 0)
				->where('sale = ?', 0)
				->order('RAND() DESC')
				->limit(6);

			$this->template->hpWeddingDressTailored = $this->catalogue->findAll()
				->where('active', true)
				->where('category', 6)
				->where('sale = ?', 0)
				->order('RAND() DESC')
				->limit(6);

			$this->template->eshopProducts = $this->products->findAll()
				->where('active', true)
				->order('name ASC')
				->limit(8);
		}

		$this->template->others = $this->productCategories->findAll()->order('name ASC');

		$this->template->rulesPage = $this->pages->findOneBy(['id' => 5]);
		$this->template->rulesPage2 = $this->pages->findOneBy(['id' => 9]);

		$this->template->currentLocale = $this->locale;

	}

	/**
	 * @return Analytics
	 */
	protected function createComponentAnalytics()
	{
		$trackingID = isset($this->context->parameters['settings']['analytics']) ? $this->context->parameters['settings']['analytics'] : null;

		return new Analytics($trackingID);
	}

	/**
	 * @param $resource
	 */
	protected function setResourceSlugs($resource)
	{
		$resourceSlugs = [];

		foreach ( $this->localeManager->getLocales() as $locale ) {
			if ( !$resource ) {
				$resourceSlugs[$locale] = null;
				continue;
			}

			$column = $this->localeManager->getColumnNameByLocale('slug', $locale);
			$resourceSlugs[$locale] = $resource->$column;
		}

		$this->template->resourceSlugs = $resourceSlugs;
	}

	/**
	 * @param $resource
	 */
	protected function doResourceRoutine($resource)
	{
		if ( !$this->isMainPage() )
			$this->setResourceSlugs($resource);

		$keywords = $this->columnTranslator->transCol($resource, 'keywords');
		if($keywords)
			$this->template->keywords = $keywords;

		$description = $this->columnTranslator->transCol($resource, 'description');
		if($description)
			$this->template->description = $description;
	}

	protected function createComponentContactForm()
	{
		$form = new Form();

		$form->addText('name', 'Jméno')
			->setRequired('Zadejte Vaše jméno.');

		$form->addText('phone')
			->addRule(Form::FILLED, 'Zadejte Váš telefon.');

		$form->addText('email', 'E-mail')
			->setRequired('Zadejte Váš e-mail.')
			->setType('email')
			->addRule(Form::EMAIL, 'Zadaný e-mail nemá platný formát e-mailové adresy.');

		$form->addTextArea('message', 'Zpráva')
			->setRequired('Vyplňte Vaší zprávu.');

		$form->addCheckbox('data')
			->setOmitted()
			->addRule(Form::FILLED, 'Musíte souhlasit se zpracováním osobních údajů');

		$form->addSubmit('send', 'Odeslat');

		$form->onValidate[] = $this->validateReCaptcha;
		$form->onSuccess[] = $this->contactFormSubmitted;

		return $form;
	}

	public function validateReCaptcha(Form $form): void
    {
        $values = $form->getHttpData();

        // Token z reCAPTCHA
        $token = $values['g-recaptcha-response'] ?? null;
        $remoteIp = $_SERVER['REMOTE_ADDR'] ?? null;

        if (!$this->reCaptchaService->validate($token, $remoteIp)) {
            $form->addError('Ověření reCAPTCHA selhalo. Zkuste to prosím znovu.');
        }
    }

	public function contactFormSubmitted($form, $values)
	{
        $from = $this->systemSettings->getAdminSender();
		$to = $this->systemSettings->getAdminMails();

		$template = $this->createTemplate();
		$template->setFile(__DIR__ . '/../templates/mails/contact.latte');
		$template->values = $values;

		$mail = new Message();

		$mail->setFrom($from)
			->setSubject('Zpráva z webu TyANO.cz')
			->setHtmlBody($template);

		foreach ( $to as $receiver )
			$mail->addTo($receiver);

		$this->mailSender->send($mail);
		$this->smartEmailingSubscriber->send('contact', $values["email"], $values["name"]);

		$this->flashMessage('Formulář byl v pořádku odeslán. Budeme Vás kontaktovat.', 'contactForm');
		$this->redirect('this#frm-contactForm', ['contactFormSubmitted' => 1]);
	}

	/**
	 * @return Form
	 */
	protected function createComponentSearchForm()
	{
		$form = new Form();

		$form->addText('query', 'Vyhledávání');

		$form->addSubmit('send', 'Hledat');

		$form->onSuccess[] = $this->searchFormSubmitted;

		return $form;
	}

	public function searchFormSubmitted($form, $values)
	{
		$this->redirect('Search:default', ['query' => $values->query]);
	}

	protected function createComponentSizeForm()
	{
		$form = new Form();

		$sizes = $this->sizes->findAll()->order('name ASC')->where('weddingDress', 1)->fetchPairs('id', 'name');
		$form->addSelect('size_id', null, $sizes);

		$form->addSubmit('send', 'Zobrazit');

		$form->onSuccess[] = $this->sizeFormSubmitted;

		return $form;
	}

	public function sizeFormSubmitted($form)
	{
		$values = $form->getValues();

		$this->redirect('Catalogue:default', ['s' => [$values->size_id]]);
	}

	public function showSummerSalePopup() {

		if($this->httpRequest->getCookie('summerSalePopup')) {

			return false;

		} else {

			return true;

		}

	}

	/**
	 * @param int
	 * 
	 * @return bool
	 */
	public function isCustomCalendar($productId)
	{
		if(in_array($productId, ProductManager::CUSTOM_CALENDARS_ID))
		{
			return true;
		}
		else
		{
			return false;
		}
	}

}
