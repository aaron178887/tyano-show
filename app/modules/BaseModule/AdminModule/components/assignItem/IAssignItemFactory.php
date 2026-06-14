<?php

namespace CMS\AdminModule\Components;

/**
 * Interface IAssignItemFactory
 * @package CMS\AdminModule\Components
 */
interface IAssignItemFactory
{

    /**
     * @param $editorID
     * @return AssignItem
     */
    function create($editorID);
}
