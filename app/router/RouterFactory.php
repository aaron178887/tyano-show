<?php

namespace CMS;

use CMS\Model\LocaleManager;
use Nette,
	Nette\Application\Routers\RouteList,
	Nette\Application\Routers\Route,
	Nette\Application\Routers\SimpleRouter;


/**
 * Router factory.
 */
class RouterFactory
{

	/**
	 * @var array
	 */
	protected $frontFilterTable;

	/**
	 * @var array
	 */
	protected $mainPage;

	/** @var LocaleManager */
	protected $localeManager;

	/**
	 * RouterFactory constructor.
	 * @param $frontFilterTable
	 * @param $mainPage
	 * @param LocaleManager $localeManager
	 */
	public function __construct($frontFilterTable, $mainPage, LocaleManager $localeManager)
	{
		$this->frontFilterTable = $frontFilterTable;
		$this->mainPage = $mainPage;
		$this->localeManager = $localeManager;
	}

	/**
	 * @return \Nette\Application\IRouter
	 */
	public function createRouter()
	{
		$router = new RouteList();

		$router[] = $adminRouter = new RouteList('Admin');
		$adminRouter[] = new Route('w123-admin/<presenter>/<action>[/<id>]', 'Default:default');

		$router[] = $frontRouter = new RouteList('Front');

		if ( !isset($this->mainPage['presenter']) || empty($this->mainPage['presenter']) ) $this->mainPage['presenter'] = 'Default';
		if ( !isset($this->mainPage['action']) || empty($this->mainPage['action']) ) $this->mainPage['action'] = 'default';
		if ( !isset($this->mainPage['id']) || empty($this->mainPage['id']) ) $this->mainPage['id'] = null;

		$defaultLocale = $this->localeManager->getDefaultLocale();
		$availableLocales = $this->localeManager->getLocales();
		$availableLocalesImp = implode('|', $this->localeManager->getLocales());

		$frontRouter[] = new Route("[<locale=$defaultLocale $availableLocalesImp>[/]]<presenter {$this->mainPage['presenter']}>/<id {$this->mainPage['id']}>/<action {$this->mainPage['action']}>", [
			'presenter' => [
				Route::VALUE => $this->mainPage['presenter'],
			],
			'action'    => [
				Route::VALUE => $this->mainPage['action'],
			],
			'id'        => [
				Route::VALUE => $this->mainPage['id'],
			],
		]);

		$frontRouter[] = new Route("[<locale=$defaultLocale>/]qr-code/<orderId>", [
			'presenter' => 'Order',
			'action' => 'generateQRCode',
		]);

		$frontRouter[] = new Route("[<locale=$defaultLocale>/]order-status", [
			'presenter' => 'Order',
			'action' => 'status',
		]);

		$frontRouter[] = new Route("[<locale=$defaultLocale>/]doprava-a-platba", [
			'presenter' => 'Order',
			'action' => 'deliveryPayment',
		]);

		$frontRouter[] = new Route("[<locale=$defaultLocale>/]dekujeme-za-vasi-objednavku", [
			'presenter' => 'Order',
			'action' => 'orderOk',
		]);

		$frontRouter[] = new Route("[<locale=$defaultLocale>/]kontrola-objednavek-k-recenzi", [
			'presenter' => 'Order',
			'action' => 'checkOrdersToReview',
		]);

		$frontRouter[] = new Route("[<locale=$defaultLocale>/]recenze-k-objednavce", [
			'presenter' => 'Order',
			'action' => 'orderReview',
		]);

		$frontRouter[] = new Route("[<locale=$defaultLocale>/]recenze-odeslana", [
			'presenter' => 'Order',
			'action' => 'orderReviewOk',
		]);

		$frontRouter[] = new Route("[<locale=$defaultLocale>/]eshop[/<id>]", [
			'presenter' => 'Product',
			'action' => 'list',
		]);

		$frontRouter[] = new Route("[<locale=$defaultLocale>/]kalendar-k-dotvoreni/objednavka", [
			'presenter' => 'CustomCalendar',
			'action' => 'order',
		]);

		$frontRouter[] = new Route("[<locale=$defaultLocale>/]heureka.xml", [
			'presenter' => 'Feed',
			'action' => 'heureka',
		]);

		$frontRouter[] = new Route("[<locale=$defaultLocale>/]alza.xml", [
			'presenter' => 'Feed',
			'action' => 'alza',
		]);

		$frontRouter[] = new Route("[<locale=$defaultLocale>/]facebook.xml", [
			'presenter' => 'Feed',
			'action' => 'facebook',
		]);

		$frontRouter[] = new Route("[<locale=$defaultLocale>/]blog[/<id>]", [
			'presenter' => 'News',
			'action' => 'default'
		]);

		$categories = [
			0 => 'svatebni-saty',
			1 => 'saty-pro-druzicky',
			2 => 'svrchniky-nevesty',
			3 => 'svrchniky-druzicky',
			4 => 'zavoje',
			5 => 'spolecenske-saty',
			6 => 'svatebni-saty-na-miru',
		];
		$implodedCategories = implode('|', $categories);

		$frontRouter[] = new Route("[<locale=$defaultLocale>/]vyprodej/<categorySlug $implodedCategories>[/<id>]", [
			'presenter' => 'Catalogue',
			'action' => 'sale',
		]);

		$frontRouter[] = new Route("[<locale=$defaultLocale>/]<categorySlug $implodedCategories>[/<id>]", [
			'presenter' => 'Catalogue',
			'action' => 'default',
		]);

		$frontRouter[] = new Route("[<locale=$defaultLocale>/]images", [
			'presenter' => 'Catalogue',
			'action' => 'images',
		]);

		foreach ( $availableLocales as $locale ) {

			if ( !isset($this->frontFilterTable[$locale]) )
				$keySet = $defaultLocale;
			else
				$keySet = $locale;

			$protectedKeys = implode('|', array_keys($this->frontFilterTable[$keySet]));

			$frontRouter[] = new Route("[<locale=$defaultLocale $locale>/]<presenter $protectedKeys>[/<id>][/<action>]", [
				'presenter' => [
					Route::VALUE        => 'Default',
					Route::FILTER_TABLE => $this->frontFilterTable[$keySet],
				],
				'action'    => 'default',
			]);

		}

		$frontRouter[] = new Route("[<locale=$defaultLocale $availableLocalesImp>/]<id>", [
			'presenter' => [
				Route::VALUE => 'Page',
			],
			'action'    => 'default',
			'id'        => [
				Route::FILTER_IN => function ($value) {
					return str_replace('/', '', urldecode($value));
				},
			]
		]);

		return $router;
	}

}
