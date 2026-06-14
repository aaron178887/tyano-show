<?php

namespace CMS\AdminModule\Forms;

interface ISlideFormFactory
{
    /** @return \CMS\AdminModule\Forms\SlideForm */
    function create();
}
