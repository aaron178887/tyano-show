<?php

namespace CMS\FrontModule\Presenters;

/**
 * Class SitemapPresenter
 * @package CMS\FrontModule\Presenters
 */
class SitemapPresenter extends SimpleBasePresenter
{

	/** @var  \CMS\Model\LocaleManager @inject */
	public $localeManager;

	public function actionDefault()
	{
		$modules = $this->context->parameters['sitemap'];

		foreach($modules as $key => $module)
			$modules[$key]['service'] = $this->context->getByType($module['class']);

		$this->template->modules = $modules;
		$this->template->locales = $this->localeManager->getLocales();
		$this->template->defaultLocale = $this->localeManager->getDefaultLocale();
	}
}
