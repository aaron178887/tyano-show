<?php

namespace CMS\AdminModule\Forms;

/**
 * Interface ICuponFormFactory
 * @package CMS\AdminModule\Forms
 */
interface ICuponFormFactory
{
    /** @return \CMS\AdminModule\Forms\CuponForm */
    function create();
}