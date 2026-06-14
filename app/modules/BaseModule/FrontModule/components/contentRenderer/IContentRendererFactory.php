<?php


namespace CMS\FrontModule\Components;

/**
 * Interface IContentRendererFactory
 * @package CMS\FrontModule\Components
 */
interface IContentRendererFactory
{

	/**
	 * @param $id
	 * @return ContentRenderer
	 */
	function create($id);
}
