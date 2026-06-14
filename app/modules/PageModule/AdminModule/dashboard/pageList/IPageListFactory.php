<?php

namespace CMS\AdminModule\DashboardWidgets;

/**
 * Interface IPageListFactory
 * @package CMS\AdminModule\DashboardWidgets
 */
interface IPageListFactory
{
    /** @return \CMS\AdminModule\DashboardWidgets\PageList */
    function create();
}
