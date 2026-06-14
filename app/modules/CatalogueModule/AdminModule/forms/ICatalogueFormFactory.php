<?php

namespace CMS\AdminModule\Forms;

/**
 * Interface ICatalogueFormFactory
 * @package CMS\AdminModule\Forms
 */
interface ICatalogueFormFactory
{
    /** @return \CMS\AdminModule\Forms\CatalogueForm */
    function create();
}
