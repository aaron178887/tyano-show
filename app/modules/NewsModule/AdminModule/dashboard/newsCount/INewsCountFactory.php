<?php

namespace CMS\AdminModule\DashboardWidgets;

/**
 * Interface INewsCountFactory
 * @package CMS\AdminModule\DashboardWidgets
 */
interface INewsCountFactory
{
    /** @return \CMS\AdminModule\DashboardWidgets\NewsCount */
    function create();
}
