<?php

namespace CMS\AdminModule\DashboardWidgets;

/**
 * Interface IPageCreateFactory
 * @package CMS\AdminModule\DashboardWidgets
 */
interface IPageCreateFactory
{
    /** @return \CMS\AdminModule\DashboardWidgets\BaseCreateItem */
    function create();
}
