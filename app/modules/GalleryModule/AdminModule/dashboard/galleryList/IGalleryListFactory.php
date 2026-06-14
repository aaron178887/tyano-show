<?php

namespace CMS\AdminModule\DashboardWidgets;

/**
 * Interface IGalleryListFactory
 * @package CMS\AdminModule\DashboardWidgets
 */
interface IGalleryListFactory
{
    /** @return \CMS\AdminModule\DashboardWidgets\GalleryList */
    function create();
}
