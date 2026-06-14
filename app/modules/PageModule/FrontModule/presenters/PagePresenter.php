<?php

namespace CMS\FrontModule\Presenters;

use CMS\Model\CatalogueManager;
use CMS\Model\CatalogueSizeManager;
use CMS\Model\PageManager;
use CMS\Model\GalleryManager;

/**
 * Class PagePresenter
 * @package CMS\FrontModule\Presenters
 */
class PagePresenter extends BasePresenter
{

    /** @var int */
    protected $categoryID = 0;

	/** @var PageManager @inject */
	public $pages;

	/** @var GalleryManager @inject */
	public $galleries;

	/** @var  \CMS\FrontModule\Components\IContentRendererFactory @inject */
	public $contentRendererFactory;

	/**
	 * @var string
	 */
	protected $content;


    /** @var CatalogueSizeManager @inject */
    public $catalogueSizes;

    /** @var @persistent */
    public $shapes = [];

    /** @var @persistent */
    public $s = [];

    /** @var @persistent */
    public $colors = [];

    /** @var */
    public $trends = [];

	/**
	 * @param $id
	 * @throws \Nette\Application\BadRequestException
	 */
	public function actionDefault($id,$page_num, $includeHistory)
	{

        if (!$page_num)
        {
            $page_num = 1;
        }
        $this->template->page_num = $page_num;

        $slugCol = $this->localeManager->getColumnName('slug');
		$page = $this->pages->findAll()
			->where("$slugCol = ? OR slug = ?", $id, $id)
			->where(['active' => true])
			->where('published <= ?', new \Nette\Utils\DateTime())
			->fetch();

		if ( !$page )
			throw new \Nette\Application\BadRequestException('Stránka nebyla nalezena.');

		$this->content = $this->columnTranslator->transCol($page, 'content');
		$this->template->page = $page;

		$this->template->galleryPath = $this->context->parameters['moduleParams']['gallery']['galleryPath'];
		$this->template->contactGallery = $this->galleries->findOneBy(['id' => 24]);

		$this->doResourceRoutine($page);

		if ($page->trend_id!== null)
        {

            $this->trends = [$page->trend_id];

            $catalogue = $this->getProducts($this->shapes, $this->colors, $this->s, $this->trends)
                ->order('id DESC');
            $productsCount = (clone $catalogue)->count('*');


            $limit = 9;
            $offset = ($page_num - 1) * $limit;


            if ($includeHistory) {
                #dump($page_num * $limit); die;
                $catalogue->limit($page_num * $limit);
            } else {
                $catalogue->limit($limit, $offset);
            }

            //svatebni saty
            if ($this->categoryID == 0) {

                $this->template->filterSizes = $this->sizes->findAll()->order('name ASC')->where('weddingDress', 1);

                //saty pro druzicky
            } elseif ($this->categoryID == 1) {

                $this->template->filterSizes = $this->sizes->findAll()->order('name ASC')->where('bridesmaidDress', 1);

                //svrchniky nevesty
            } elseif ($this->categoryID == 2) {

                $this->template->filterSizes = $this->sizes->findAll()->order('name ASC')->where('weddingOvercoat', 1);

                //svrchniky druzicky
            } elseif ($this->categoryID == 3) {

                $this->template->filterSizes = $this->sizes->findAll()->order('name ASC')->where('bridesmaidOvercoat', 1);
            }

            $this->template->catalogue = $catalogue;
            $this->template->productsCount = $productsCount;
            $this->template->page = $page;
            $this->template->isLastPage = $limit + $offset >= $productsCount;

            $this->template->cataloguePath = $this->context->parameters['moduleParams']['catalogue']['imagesPath'];

            $this->template->categoryID = $this->categoryID;
            $this->template->categoryName = CatalogueManager::CATEGORIES[$this->categoryID];

            $this->setView('filtr_trend');

            if ($this->isAjax()) {
                $this->redrawControl();
            }
        }

        if($page->slug == 'hostotest')
        {
            $this->setView('hostotest');
        }

        if($page->slug == 'dubnova-zkouska')
        {
            $this->setView('easter');
        }

        if($page->slug == 'potvrzeni-e-mailu')
        {
            $this->setView('hostotest-confirmation');
        }

        if($page->slug == 'hostotest-podekovani')
        {
            $this->setView('hostotest-thanks');
        }

        if($page->slug == 'vanoce-podekovani')
        {
            $this->setView('christmas-thanks');
        }

        if($page->slug == 'jak-u-nas-siti-svatebnich-satu-na-miru-probiha')
        {
            $this->setView('siti-na-miru');
        }
	}

	/**
	 * @return \CMS\FrontModule\Components\ContentRenderer
	 */
	public function createComponentContentRenderer()
	{
		return $this->contentRendererFactory->create($this->content);
	}

    public function getProducts($shapes, $colors, $sizes, $trends)
    {
        $catalogue = $this->catalogue->findAll()->where('category', $this->categoryID)->where('active', 1);

        if (count($shapes) > 0) {
            $catalogue->where('shape IN ?', $shapes);
        }

        if (count($colors) > 0) {
            $catalogue->where('color IN ?', $colors);
        }

        if (count($sizes) > 0) {
            $ids = $this->catalogueSizes->findAll()
                ->where('size_id IN ?', $sizes)
                ->fetchPairs('catalogue_id', 'catalogue_id');

            $catalogue->where('id IN ?', $ids);
        }

        if (count($trends) > 0) {
            foreach ($trends as $trend) {
                if (in_array($trend, array_keys(CatalogueManager::TRENDS))) {
                    $catalogue->where('trend_' . $trend, true);
                }
            }
        }

        return $catalogue;
    }

    public function getCountWith($filterType, $id)
    {
        if ($filterType == 'shapes')
            $catalogue = $this->getProducts([$id], $this->colors, $this->s, $this->trends);
        else if ($filterType == 'colors')
            $catalogue = $this->getProducts($this->shapes, [$id], $this->s, $this->trends);
        else if ($filterType == 's')
            $catalogue = $this->getProducts($this->shapes, $this->colors, [$id], $this->trends);
        else if ($filterType == 'trends')
            $catalogue = $this->getProducts($this->shapes, $this->colors, $this->s, [$id]);

        return $catalogue->count('*');
    }
}