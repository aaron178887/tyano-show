<?php

namespace CMS\AdminModule\Forms;

/**
 * Interface IPageFormFactory
 * @package CMS\AdminModule\Forms
 */
interface IPageFormFactory
{
    /** @return \CMS\AdminModule\Forms\PageForm */
    function create();
}
