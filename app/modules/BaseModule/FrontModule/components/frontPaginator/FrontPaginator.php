<?php


namespace CMS\FrontModule\Components;


/**
 * Class FrontPaginator
 * @package CMS\FrontModule\Components
 */
class FrontPaginator extends \VisualPaginator
{

	use BaseControlTrait;

	public function beforeRender()
	{
		parent::beforeRender();
	}
}
