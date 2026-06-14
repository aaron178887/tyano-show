<?php

namespace CMS\AdminModule\DashboardWidgets;

/**
 * Interface IGalleryCreateFactory
 * @package CMS\AdminModule\DashboardWidgets
 */
interface IGalleryCreateFactory
{
    /** @return \CMS\AdminModule\DashboardWidgets\BaseCreateItem */
    function create();
}
