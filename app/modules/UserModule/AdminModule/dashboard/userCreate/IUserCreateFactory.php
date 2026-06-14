<?php

namespace CMS\AdminModule\DashboardWidgets;

/**
 * Interface IUserCreateFactory
 * @package CMS\AdminModule\DashboardWidgets
 */
interface IUserCreateFactory
{
    /** @return \CMS\AdminModule\DashboardWidgets\BaseCreateItem */
    function create();
}
