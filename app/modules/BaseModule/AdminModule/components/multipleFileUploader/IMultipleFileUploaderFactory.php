<?php

namespace CMS\AdminModule\Components;

/**
 * Interface IMultipleFileUploaderFactory
 * @package CMS\AdminModule\Components
 */
interface IMultipleFileUploaderFactory
{

    /**
     * @return MultipleFileUploader
     */
    function create($inputName);
}
