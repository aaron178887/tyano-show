<?php

namespace CMS\AdminModule\DashboardWidgets;

/**
 * Interface IGalleryCountFactory
 * @package CMS\AdminModule\DashboardWidgets
 */
interface IGalleryCountFactory
{
    /** @return \CMS\AdminModule\DashboardWidgets\GalleryCount */
    function create();
}
