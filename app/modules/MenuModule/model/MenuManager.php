<?php

namespace CMS\Model;


/**
 * Class MenuManager
 * @package CMS\Model
 */
class MenuManager extends BaseManager
{

	/**
	 * @var string
	 */
	protected $tableName = 'menu';

	/**
	 * Menu cache key
	 */
	const CACHE_KEY = 'menu';

	/**
	 * @param int $section
	 * @return array
	 */
	public function buildArrayTree($section = 0)
	{
		$items = (array) $this->findAll()
			->where('section', $section)
			->order('order ASC')
			->fetchAll();

		$itemsArray = [];
		foreach ( $items as $item ) {
			$itemsArray[] = $item->toArray();
		}

		return $this->findRecursivelyByParent($itemsArray, null);
	}


	/**
	 * @param $array
	 * @param $parent_id
	 * @return array
	 */
	protected function findRecursivelyByParent($array, $parent_id)
	{
		$matches = [];

		foreach ( $array as $key => $item ) {
			if ( $item['parent_id'] != $parent_id )
				continue;

			$matches[$item['id']] = $item;
			$matches[$item['id']]['children'] = $this->findRecursivelyByParent($array, $item['id']);
		}

		return $matches;
	}

	/**
	 * @param array $values
	 * @param null $parent_id
	 * @param int $order
	 * @param int $section
	 * @return int
	 */
	public function updateMenu(array $values, $parent_id = null, $order = 1, $section = 0)
	{
		foreach ( $values as $value ) {
			$items = $this->findAll()
				->where('client_id', $this->clientID->getID())
				->where('id', $value['id'])
				->where('section', $section);

			$items->update(['order' => $order, 'parent_id' => $parent_id]);

			$order++;
			if ( isset($value['children']) )
				$order = $this->updateMenu($value['children'], $value['id'], $order, $section);
		}

		return $order;
	}

	/**
	 * @param $id
	 * @return bool
	 */
	public function delete($id)
	{
		$submenu = $this->findAll()->where('parent_id', $id)->count();

		if ( $submenu )
			return false;

		$this->findAll()->where('id', $id)->delete();

		return true;
	}

}
 