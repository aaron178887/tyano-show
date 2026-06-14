<?php

namespace CMS\AdminModule\Forms;

/**
 * Interface IOrderFormFactory
 * @package CMS\AdminModule\Forms
 */
interface IOrderFormFactory
{
    /** @return \CMS\AdminModule\Forms\OrderForm */
    function create();
}
