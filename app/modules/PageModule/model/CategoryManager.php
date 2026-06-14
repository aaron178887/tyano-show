<?php

namespace CMS\Model;


/**
 * Class CategoryManager
 * @package CMS\Model
 */
class CategoryManager extends BaseManager
{

	/**
	 * @var string
	 */
	protected $tableName = 'category';

	/**
	 * @param $id
	 * @return int
	 */
	public function delete($id)
	{
		$count = $this->findAll()->select('COUNT(DISTINCT(:page.id)) AS page_count')->where('category.id', $id)->fetch();

		if($count->page_count)
			return -1;
		else
			return parent::delete($id);
	}
}
 