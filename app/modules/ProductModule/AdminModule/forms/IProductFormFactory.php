<?php

namespace CMS\AdminModule\Forms;

/**
 * Interface IProductFormFactory
 * @package CMS\AdminModule\Forms
 */
interface IProductFormFactory
{
    /** @return \CMS\AdminModule\Forms\ProductForm */
    function create();
}
