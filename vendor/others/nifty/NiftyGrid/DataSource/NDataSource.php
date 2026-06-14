<?php
/**
 * NiftyGrid - DataGrid for Nette
 *
 * @author	Jakub Holub
 * @copyright	Copyright (c) 2012 Jakub Holub
 * @license     New BSD Licence
 * @link        http://addons.nette.org/cs/niftygrid
 */
namespace NiftyGrid\DataSource;

use NiftyGrid\FilterCondition;

/**
 * Class NDataSource
 * @package NiftyGrid\DataSource
 */
class NDataSource implements IDataSource
{

	/**
	 * @var
	 */
	private $table;

	/**
	 * NDataSource constructor.
	 * @param $table
	 */
	public function __construct($table)
	{
		$this->table = $table;
	}

	/**
	 * @return mixed
	 */
	public function getData()
	{
		return $this->table;
	}

	/**
	 * @return mixed
	 */
	public function getPrimaryKey()
	{
		return $this->table->getPrimary();
	}

	/**
	 * @param string $column
	 * @return mixed
	 */
	public function getCount($column = "*")
	{
		return $this->table->count($column);
	}

	/**
	 * @param string $by
	 * @param string $way
	 */
	public function orderData($by, $way)
	{
		$this->table->order($by." ".$way);
	}

	/**
	 * @param int $limit
	 * @param int $offset
	 */
	public function limitData($limit, $offset)
	{
		$this->table->limit($limit, $offset);
	}

	/**
	 * @param array $filters
	 */
	public function filterData(array $filters)
	{
		foreach($filters as $filter){
			if($filter["type"] == FilterCondition::WHERE){
				$column = $filter["column"];
				$value = $filter["value"];
				if(!empty($filter["columnFunction"])){
					$column = $filter["columnFunction"]."(".$filter["column"].")";
				}
				$column .= $filter["cond"];
				if(!empty($filter["valueFunction"])){
					$column .= $filter["valueFunction"]."(?)";
				}
				$this->table->where($column, $value);
			}
		}
	}
}
