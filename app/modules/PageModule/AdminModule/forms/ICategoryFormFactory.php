<?php

namespace CMS\AdminModule\Forms;

/**
 * Interface ICategoryFormFactory
 * @package CMS\AdminModule\Forms
 */
interface ICategoryFormFactory
{
    /** @return \CMS\AdminModule\Forms\CategoryForm */
    function create();
}
