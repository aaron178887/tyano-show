<?php

namespace CMS\AdminModule\Forms;

/**
 * Interface INewsFormFactory
 * @package CMS\AdminModule\Forms
 */
interface INewsFormFactory
{
    /** @return \CMS\AdminModule\Forms\NewsForm */
    function create();
}
