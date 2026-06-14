<?php


namespace CMS\Model;


/**
 * Class ClientID
 * @package CMS\Model
 */
class ClientID
{

	/**
	 * @var int
	 */
	protected $id;

	/**
	 * ClientID constructor.
	 * @param $client_id
	 */
	public function __construct($client_id)
	{
		$this->id = $client_id;
	}

	/**
	 * @return int
	 */
	public function getID()
	{
		return $this->id;
	}
}
 