<?php


namespace CMS\Model;


use Nette\Database\Context;

/**
 * Class BaseManager
 * @package CMS\Model
 */
abstract class BaseManager
{

	/**
	 * @var string
	 */
	protected $tableName;

	/**
	 * @var Context
	 */
	protected $database;

	/** @var  ClientID */
	protected $clientID;

	/**
	 * BaseManager constructor.
	 * @param Context $database
	 * @param ClientID $clientID
	 */
	public function __construct(Context $database, ClientID $clientID)
	{
		if ( !isset($this->tableName) ) {
			$class = get_called_class();
			throw new \Nette\InvalidStateException("Property \$tableName must be defined in $class.");
		}

		$this->database = $database;
		$this->clientID = $clientID;
	}

	/**
	 * @return Context
	 */
	public function getConnection()
	{
		return $this->database;
	}

	/**
	 * @return \Nette\Database\Table\Selection
	 */
	protected function getTable()
	{
		if( $this->tableName === "cupon_product")
			return $this->database->table($this->tableName);
		else
			return $this->database->table($this->tableName)->where($this->tableName . '.client_id', $this->clientID->getID());
	}

	/**
	 * @return \Nette\Database\Table\Selection
	 */
	public function findAll()
	{
		return $this->getTable();
	}

	/**
	 * @return \Nette\Database\Table\Selection
	 */
	public function findAllRaw()
	{
		return $this->database->table($this->tableName);
	}

	/**
	 * @param array $by
	 * @return \Nette\Database\Table\Selection
	 */
	public function findBy(array $by)
	{
		return $this->getTable()->where($by);
	}

	/**
	 * @param array $by
	 * @return \Nette\Database\Table\ActiveRow|false
	 */
	public function findOneBy(array $by)
	{
		return $this->findBy($by)->limit(1)->fetch();
	}

	/**
	 * @param int $id
	 * @return \Nette\Database\Table\ActiveRow|false
	 */
	public function find($id)
	{
		return $this->findOneBy(['id' => $id]);
	}

	/**
	 * Creates and inserts new row to database.
	 *
	 * @param array $values row values
	 * @param bool $includeClientID
	 * @throws \Nette\Application\BadRequestException
	 * @throws \Exception
	 * @throws \PDOException
	 * @return \Nette\Database\Table\ActiveRow created row
	 */
	public function createRow(array $values, $includeClientID = true)
	{
		if($includeClientID)
			$values['client_id'] = $this->clientID->getID();

		try {
			return $this->getTable()->insert($values);

		} catch ( \PDOException $e ) {
			if ( $e->getCode() == 23000 ) {
				throw new \Nette\Application\BadRequestException();
			} else {
				throw $e;
			}
		}
	}

	/**
	 * @param array $values
	 * @throws \Nette\Application\BadRequestException
	 */
	public function simpleCreateRow(array $values)
	{
		$values['client_id'] = $this->clientID->getID();

		$this->simpleSave($values);
	}

	/**
	 * @param array $rows
	 * @throws \Nette\Application\BadRequestException
	 */
	public function createMultipleRows(array $rows)
	{
		foreach($rows as $key => $row)
			$rows[$key]['client_id'] = $this->clientID->getID();

		$this->simpleSave($rows);
	}

	/**
	 * @param $values
	 * @return \Nette\Database\ResultSet
	 * @throws \Nette\Application\BadRequestException
	 */
	protected function simpleSave($values)
	{
		try {
			return $this->getConnection()->query('INSERT INTO ' . $this->tableName, $values);
		} catch ( \PDOException $e ) {
			if ( $e->getCode() == 23000 ) {
				throw new \Nette\Application\BadRequestException();
			} else {
				throw $e;
			}
		}
	}

	/**
	 * Insert row in database or update existing one.
	 *
	 * @param array
	 * @return \Nette\Database\Table\ActiveRow automatically found based on first 'column => value' pair in $values
	 */
	public function createOrUpdate(array $values)
	{
		$values['client_id'] = $this->clientID->getID();

		$pairs = [];
		foreach ( $values as $key => $value ) {
			$pairs[] = "`$key` = ?";
		}

		$pairs = implode(', ', $pairs);
		$values = array_values($values);

		$this->database->queryArgs(
			'INSERT INTO `' . $this->tableName . '` SET ' . $pairs .
			' ON DUPLICATE KEY UPDATE ' . $pairs, array_merge($values, $values)
		);

		return $this->findOneBy(func_get_arg(0));
	}


	/**
	 * @param $id
	 * @return int
	 */
	public function delete($id)
	{
		$count = $this->findAll()->where('id', $id)->count('*');

		$this->findAll()->where('id', $id)->delete();

		return $count;
	}

}