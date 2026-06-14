<?php

namespace CMS\FrontModule\Renderable;

/**
 * Interface IGalleryRendererFactory
 * @package CMS\FrontModule\Renderable
 */
interface IGalleryRendererFactory
{

    /**
     * @param $id
     * @return GalleryRenderer
     */
    function create($id);
}
