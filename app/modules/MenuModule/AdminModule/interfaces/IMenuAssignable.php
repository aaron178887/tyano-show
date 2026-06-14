<?php


namespace CMS\AdminModule;


/**
 * Interface IMenuAssignable
 * @package CMS\AdminModule
 */
interface IMenuAssignable
{

	/**
	 * @param $id
	 * @return mixed
	 */
	public function checkItemExistence($id);

	public function getValues();

	public function getBaseLink();

	/**
	 * @param $id
	 * @return mixed
	 */
	public function getLinkParam($id);
}
