<?php

namespace CMS\AdminModule\Forms;

/**
 * Interface IMenuFormFactory
 * @package CMS\AdminModule\Forms
 */
interface IMenuFormFactory
{
    /** @return \CMS\AdminModule\Forms\MenuForm */
    function create();
}
