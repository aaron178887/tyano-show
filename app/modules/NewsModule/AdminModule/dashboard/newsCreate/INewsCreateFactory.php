<?php

namespace CMS\AdminModule\DashboardWidgets;

/**
 * Interface INewsCreateFactory
 * @package CMS\AdminModule\DashboardWidgets
 */
interface INewsCreateFactory
{
    /** @return \CMS\AdminModule\DashboardWidgets\BaseCreateItem */
    function create();
}
