<?php

namespace CMS\FrontModule\Components;

/**
 * Interface IMenuFactory
 * @package CMS\FrontModule\Components
 */
interface IMenuFactory
{

	/**
	 * @param $section
	 * @return Menu
	 */
	function create($section);
}
