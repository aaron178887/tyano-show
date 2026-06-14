<?php

namespace CMS\AdminModule\Forms;

/**
 * Interface IGalleryFormFactory
 * @package CMS\AdminModule\Forms
 */
interface IGalleryFormFactory
{
    /** @return \CMS\AdminModule\Forms\GalleryForm */
    function create();
}
