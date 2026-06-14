<?php

namespace CMS\Common;

use CMS\Model\LocaleManager;

/**
 * Class ColumnTranslator
 * @package CMS\Common
 */
class ColumnTranslator
{

	/** @var LocaleManager */
	protected $localeManager;

	/**
	 * @param LocaleManager $localeManager
	 */
	public function __construct(LocaleManager $localeManager)
	{
		$this->localeManager = $localeManager;
	}

	/**
	 * @param $row
	 * @param $column
	 * @return string
	 */
	public function transCol($row, $column)
	{
		if ( is_array($row) )
			return $this->transColArray($row, $column);

		if ( !$row )
			return '';

		$locColumn = $this->localeManager->getColumnName($column);
		if ( isset($row->$locColumn) && !empty($row->$locColumn) )
			return $row->$locColumn;

		return $row->$column;
	}

	/**
	 * @param $row
	 * @param $column
	 * @return string
	 */
	public function transColArray($row, $column)
	{
		if ( !count($row) )
			return '';

		$locColumn = $this->localeManager->getColumnName($column);
		if ( isset($row[$locColumn]) && !empty($row[$locColumn]) )
			return $row[$locColumn];

		return $row[$column];
	}
}
