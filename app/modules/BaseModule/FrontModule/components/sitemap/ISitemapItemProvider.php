<?php

namespace CMS\FrontModule\Components;

/**
 * Interface ISitemapItemProvider
 * @package CMS\FrontModule\Components
 */
interface ISitemapItemProvider
{

	/**
	 * @param $locale
	 * @return mixed
	 */
	public function getAll($locale);
}
