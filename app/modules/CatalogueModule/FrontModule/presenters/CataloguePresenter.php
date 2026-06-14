<?php

namespace CMS\FrontModule\Presenters;

use CMS\Model\CatalogueManager;
use CMS\Model\CatalogueSizeManager;
use Nette\Diagnostics\Debugger;
use Tracy\Debugger as TracyDebugger;

/**
 * Class CataloguePresenter
 * @package CMS\FrontModule\Presenters
 */
class CataloguePresenter extends BasePresenter
{
    /** @var @persistent */
    public $categorySlug;

    /** @var int */
    protected $categoryID;

    /** @var CatalogueManager @inject */
    public $catalogue;

    /** @var CatalogueSizeManager @inject */
    public $catalogueSizes;

    /** @var @persistent */
    public $shapes = [];

    /** @var @persistent */
    public $s = [];

    /** @var @persistent */
    public $colors = [];

    /** @var @persistent */
    public $trends = [];

    /** @var  \CMS\FrontModule\Components\IContentRendererFactory @inject */
	public $contentRendererFactory;

    /**
	 * @var string
	 */
	protected $content;


    public function startup()
    {
        parent::startup();

        $this->categoryID = $this->catalogue->getCategoryIDBySlug($this->categorySlug);
    }

    /**
     * @param null $id
     * @throws \Nette\Application\BadRequestException
     */
    public function actionDefault($id = null, $includeHistory = false)
    {
        if ($id) 
        {
            $product = $this->catalogue->findOneBy([
                'slug' => $id,
                'category' => $this->categoryID,
                'sale' => false,
            ]);

            if (!$product)
                throw new \Nette\Application\BadRequestException('Produkt nebyl nalezen.');

            if($this->categoryID == 6)
            {
                $this->setView('detailTailored');
            }    
            else 
            {
                $this->setView('detail');
            }
            
            $this->template->product = $product;
        } 
        else 
        {
            $page = $this->getParameter('page');
            if (!$page)
                $page = 1;

            $catalogue = $this->getProducts($this->shapes, $this->colors, $this->s, $this->trends)
                ->order('id DESC');
            $productsCount = (clone $catalogue)->count('*');

            $limit = 9;
            $offset = ($page - 1) * $limit;

            if ($includeHistory) {
                $catalogue->limit($page * $limit);
            } else {
                $catalogue->limit($limit, $offset);
            }


            //svatebni saty
            if ($this->categoryID == 0) 
            {
                $this->template->filterSizes = $this->sizes->findAll()->order('name ASC')->where('weddingDress', 1);

                $this->template->textContent = $this->pages->findOneBy(['slug' => 'svatebni-saty']);
                $this->content = $this->template->textContent->content;
            } 
            //saty pro druzicky
            elseif ($this->categoryID == 1) 
            {
                $this->template->filterSizes = $this->sizes->findAll()->order('name ASC')->where('bridesmaidDress', 1);
            } 
            //svrchniky nevesty
            elseif ($this->categoryID == 2) 
            {
                $this->template->filterSizes = $this->sizes->findAll()->order('name ASC')->where('weddingOvercoat', 1);
            }
            //svrchniky druzicky 
            elseif ($this->categoryID == 3) 
            {
                $this->template->filterSizes = $this->sizes->findAll()->order('name ASC')->where('bridesmaidOvercoat', 1);
            } 
            //spolecenske saty
            elseif ($this->categoryID == 5) 
            {
                $this->template->filterSizes = $this->sizes->findAll()->order('name ASC')->where('eveningDress', 1);

                $this->template->textContent = $this->pages->findOneBy(['slug' => 'spolecenske-saty']);
                $this->content = $this->template->textContent->content;
            }
            //svatebni saty na miru 
            elseif ($this->categoryID == 6) 
            {
                $this->template->filterSizes = $this->sizes->findAll()->order('name ASC')->where('weddingDressTailored', 1);

                $this->template->textContent = $this->pages->findOneBy(['slug' => 'svatebni-saty-na-miru']);
                $this->content = $this->template->textContent->content;
            } 

            $this->template->catalogue = $catalogue;
            $this->template->productsCount = $productsCount;
            $this->template->page = $page;
            $this->template->isLastPage = $limit + $offset >= $productsCount;
        }

        $this->template->cataloguePath = $this->context->parameters['moduleParams']['catalogue']['imagesPath'];

        $this->template->categoryID = $this->categoryID;
        $this->template->categoryName = CatalogueManager::CATEGORIES[$this->categoryID];

        if ($this->isAjax()) {
            $this->redrawControl();
        }
    }


    /**
     * @param null $id
     * @throws \Nette\Application\BadRequestException
     */
    public function actionSale($id = null, $includeHistory = false)
    {
        if ($id) 
        {
            $product = $this->catalogue->findOneBy([
                'slug' => $id,
                'category' => $this->categoryID,
                'sale' => true,
            ]);

            if (!$product)
                throw new \Nette\Application\BadRequestException('Produkt nebyl nalezen.');

            if($this->categoryID == 6)
            {
                $this->template->eshopProducts = $this->products->findAll()
                    ->where('active', true)
                    ->order('name ASC')
                    ->limit(8);

                $this->setView('detailTailored');
            }    
            else 
            {
                $this->setView('detail');
            }

            $this->template->product = $product;
        } 
        else 
        {
            $page = $this->getParameter('page');
            if (!$page)
                $page = 1;

            $catalogue = $this->getProducts($this->shapes, $this->colors, $this->s, $this->trends, true)
                ->order('id DESC');
            $productsCount = (clone $catalogue)->count('*');

            $limit = 9;
            $offset = ($page - 1) * $limit;

            if ($includeHistory) {
                $catalogue->limit($page * $limit);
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
            
            } elseif ($this->categoryID == 5) {

                $this->template->filterSizes = $this->sizes->findAll()->order('name ASC')->where('eveningDress', 1);

            } elseif ($this->categoryID == 6) {

                $this->template->filterSizes = $this->sizes->findAll()->order('name ASC')->where('weddingDressTailored', 1);

            } 

            $this->template->catalogue = $catalogue;
            $this->template->productsCount = $productsCount;
            $this->template->page = $page;
            $this->template->isLastPage = $limit + $offset >= $productsCount;
        }

        $this->template->cataloguePath = $this->context->parameters['moduleParams']['catalogue']['imagesPath'];

        $this->template->categoryID = $this->categoryID;
        $this->template->categoryName = CatalogueManager::CATEGORIES[$this->categoryID];

        if ($this->isAjax()) {
            $this->redrawControl();
        }
    }

    public function getProducts($shapes, $colors, $sizes, $trends, $sale = false)
    {
        $catalogue = $this->catalogue->findAll()->where('category', $this->categoryID)->where('active', 1)->where('sale', $sale);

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
            $trendsCond = [];

            foreach ($trends as $trend) {
                if (in_array($trend, array_keys(CatalogueManager::TRENDS))) {
                    $trendsCond[] = "trend_".$trend." = 1";
                }
            }

            $catalogue->whereOr($trendsCond);
        }

        return $catalogue;
    }

    public function getCountWith($filterType, $id, $sale = false)
    {
        if ($filterType == 'shapes')
            $catalogue = $this->getProducts([$id], $this->colors, $this->s, $this->trends, $sale);
        else if ($filterType == 'colors')
            $catalogue = $this->getProducts($this->shapes, [$id], $this->s, $this->trends, $sale);
        else if ($filterType == 's')
            $catalogue = $this->getProducts($this->shapes, $this->colors, [$id], $this->trends, $sale);
        else if ($filterType == 'trends')
            $catalogue = $this->getProducts($this->shapes, $this->colors, $this->s, [$id], $sale);

        return $catalogue->count('*');
    }

    public function actionImages()
    {
        $products = $this->catalogue->findAll()->where('category', 0)->order('name ASC');
        $cataloguePath = $this->context->parameters['moduleParams']['catalogue']['imagesPath'];

        foreach ($products as $product) {

            $image = $product->related('catalogue_image')->order('order DESC')->limit(1)->fetch();
            if ($image) {
                echo '<a href="' . $this->template->basePath . '/' . $cataloguePath . '/' . $product->id . '/' . $image->name . '">' . $product->name . '</a><br>';
            }
        }

        exit();
    }

    /**
	 * @return \CMS\FrontModule\Components\ContentRenderer
	 */
	public function createComponentContentRenderer()
	{
		return $this->contentRendererFactory->create($this->content);
	}
}
