<?php

namespace CMS\AdminModule\AssignItem;

/**
 * Interface IGalleryAssignFactory
 * @package CMS\AdminModule\AssignItem
 */
interface IGalleryAssignFactory
{
    /** @return \CMS\AdminModule\AssignItem\GalleryAssign */
    function create();
}
