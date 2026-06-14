<?php

namespace CMS\AdminModule\DashboardWidgets;

/**
 * Interface IUserListFactory
 * @package CMS\AdminModule\DashboardWidgets
 */
interface IUserListFactory
{
    /** @return \CMS\AdminModule\DashboardWidgets\UserList */
    function create();
}
