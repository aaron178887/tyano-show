<?php

namespace CMS\AdminModule\Forms;

/**
 * Interface ICalendarProductFormFactory
 * @package CMS\AdminModule\Forms
 */
interface ICalendarProductFormFactory
{
    /** @return \CMS\AdminModule\Forms\CalendarProductForm */
    function create();
}
