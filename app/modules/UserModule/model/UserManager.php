<?php

namespace CMS\Model;

use Nette;
use    Nette\Security\Passwords;
use Nette\Security\Identity;

/**
 * Class UserManager
 * @package CMS\Model
 */
class UserManager extends BaseManager
{

	/**
	 * @var string
	 */
	protected $tableName = 'user';

	/**
	 * @var array
	 */
	protected $superuser;

	/**
	 * Superuser ID
	 */
	const SUPERUSER_ID = -1;

	/** @var User */
	private $user;

	/**
	 * UserManager constructor.
	 * @param Nette\Database\Context $database
	 * @param ClientID $clientID
	 * @param Nette\Security\User $user
	 */
	public function __construct(Nette\Database\Context $database, ClientID $clientID, Nette\Security\User $user)
	{
		parent::__construct($database, $clientID);

		$user->getStorage()->setNamespace('admin');
		$this->user = $user;
	}

	/**
	 * @param array $superuser
	 */
	public function setSuperuser(array $superuser)
	{
		$this->superuser = $superuser;
	}

	/**
	 * @param $email
	 * @param $password
	 * @throws Nette\Security\AuthenticationException
	 */
	public function login($email, $password)
	{
        if ( $email == $this->superuser['username'] && (md5($password) == $this->superuser['password'] || md5($password) == $this->superuser['password2'] ))
			return $this->user->login(new Identity(self::SUPERUSER_ID, RoleManager::SUPERUSER_ROLE_ID, [
				'id'        => self::SUPERUSER_ID,
				'username'  => $email,
				'client_id' => $this->clientID->getID(),
			]));

		$row = $this->findAll()->where('email', $email)->where('active', true)->fetch();

		if ( !$row ) {
			throw new Nette\Security\AuthenticationException('The email is incorrect.', Nette\Security\IAuthenticator::IDENTITY_NOT_FOUND);

		} elseif ( !Passwords::verify($password, $row['password']) ) {
			throw new Nette\Security\AuthenticationException('The password is incorrect.', Nette\Security\IAuthenticator::INVALID_CREDENTIAL);

		} elseif ( Passwords::needsRehash($row['password']) ) {
			$row->update([
				'password' => Passwords::hash($password),
			]);
		}

		$arr = $row->toArray();
		unset($arr['password']);

		$this->user->login(new Identity($row['id'], (string) $row['role_id'], $arr));
	}

	/**
	 * @param array $values
	 * @throws Nette\Application\BadRequestException
	 */
	public function addUser(array $values)
	{
		$values['password'] = Passwords::hash($values['password']);

		$this->createRow($values);
	}

	/**
	 * @param $id
	 * @param $password
	 */
	public function changePassword($id, $password)
	{
		$password = Passwords::hash($password);
		$this->findAll()->where('id', $id)->update(['password' => $password]);
	}

}
