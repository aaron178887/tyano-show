<?php

namespace CMS\Model;


/**
 * Class ReservationManager
 * @package CMS\Model
 */
class ReservationManager extends BaseManager
{

	const STATE_NEW = 0;
	const STATE_APPROVED = 1;

	public static $states = [
		self::STATE_NEW => 'Nepotvrzeno',
		self::STATE_APPROVED => 'Potvrzeno',
	];

	public static $times = [
		0 => '8:00 - 10:00',
		1 => '10:00 - 12:00',
		2 => '12:00 - 14:00',
		3 => '14:00 - 16:00',
	];

	public static $fromHour = [
		0 => 8,
		1 => 10,
		2 => 12,
		3 => 14,
	];

	/**
	 * @var string
	 */
	protected $tableName = 'reservation';

	/**
	 * @param $id
	 * @return int
	 */
	public function delete($id)
	{
		$reservations = $this->findAll()->where('id', $id);
		$count = count($reservations);
		$reservations->delete();

		return $count;
	}
}
