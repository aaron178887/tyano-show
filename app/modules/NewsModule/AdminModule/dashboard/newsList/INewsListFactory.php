<?php

namespace CMS\AdminModule\DashboardWidgets;

/**
 * Interface INewsListFactory
 * @package CMS\AdminModule\DashboardWidgets
 */
interface INewsListFactory
{
    /** @return \CMS\AdminModule\DashboardWidgets\NewsList */
    function create();
}
