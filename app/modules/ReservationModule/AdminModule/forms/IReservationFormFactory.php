<?php

namespace CMS\AdminModule\Forms;

/**
 * Interface IReservationFormFactory
 * @package CMS\AdminModule\Forms
 */
interface IReservationFormFactory
{
    /** @return \CMS\AdminModule\Forms\ReservationForm */
    function create();
}
