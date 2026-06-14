<?php

namespace CMS\AdminModule\DashboardWidgets;

/**
 * Interface IPageCountFactory
 * @package CMS\AdminModule\DashboardWidgets
 */
interface IPageCountFactory
{
    /** @return \CMS\AdminModule\DashboardWidgets\PageCount */
    function create();
}
