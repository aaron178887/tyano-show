<?php

namespace CMS\AdminModule\DashboardWidgets;

/**
 * Interface IUserCountFactory
 * @package CMS\AdminModule\DashboardWidgets
 */
interface IUserCountFactory
{
    /** @return \CMS\AdminModule\DashboardWidgets\UserCount */
    function create();
}
