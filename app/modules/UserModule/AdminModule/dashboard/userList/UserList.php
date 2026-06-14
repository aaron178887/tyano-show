<?php


namespace CMS\AdminModule\DashboardWidgets;


use CMS\Model\UserManager;
use Nette\Utils\Html;

/**
 * Class UserList
 * @package CMS\AdminModule\DashboardWidgets
 */
class UserList extends BaseItemList
{

	/**
	 * UserList constructor.
	 * @param \Nette\ComponentModel\IContainer $widgetParams
	 * @param UserManager $users
	 */
	public function __construct($widgetParams, UserManager $users)
	{
		$list = $users->findAll()->select('user.id, user.active, user.username, role.name AS role_name')->order('id DESC')->limit(5);

		parent::__construct($widgetParams, $list);
	}

	/**
	 * @param $presenter
	 */
	protected function attached($presenter)
	{
		$this->addColumn('username', 'Login', function ($row) use ($presenter) {
			return Html::el('a')->setHref($presenter->link('User:edit', $row['id']))->setText($row['username']);
		});
		$this->addColumn('role_name', 'Role');
		$this->addColumn('active', 'Aktivní', function ($row) use ($presenter) {
			$text = $row['active'] ? 'Ano' : 'Ne';
			$class = $row['active'] ? 'label-success' : 'label-danger';

			return Html::el('span')->addClass('label')->addClass($class)->setText($text);
		});

		parent::attached($presenter);
	}

}
