<?php

namespace CMS\AdminModule\Grids;


use CMS\Model\ProductManager;
use CMS\Model\ProductCategoryManager;
use Nette\Utils\Html;
use NiftyGrid\DataSource\NDataSource;
use NiftyGrid\Grid;

/**
 * Class ProductGrid
 * @package CMS\AdminModule\Grids
 */
class ProductGrid extends Grid
{

    /** @var ProductManager */
    protected $products;

    /** @var ProductCategoryManager */
    protected $productCategories;

    /**
	 * @param ProductManager $products
	 */
    public function __construct(ProductManager $products, ProductCategoryManager $productCategories)
    {
        parent::__construct();
        $this->products = $products;
        $this->productCategories = $productCategories;
    }

    /**
	 * @param $presenter
	 */
    protected function configure($presenter)
    {
        $source = new NDataSource($this->products->findAll()->select('product.id, product.name, product.active, product.price, product.category_id'));
        $this->setDataSource($source);

        $this->setPerPageValues([10, 20, 40]);

        $this->setDefaultOrder('product.name ASC');

        $this->addColumn('name', 'Název')
            ->setRendererx(function ($row) {
                return Html::el('a')->setHref($this->presenter->link('Product:edit', $row['id']))->setText($row['name']);
            })
            ->setTableName('product.name')
            ->setTextFilter();

        $this->addColumn('category_id', 'Kategorie')
            ->setRendererx(function ($row) {
                return $this->productCategories->findOneBy(['id' => $row['category_id']])->name;
            })
            ->setSelectFilter($this->productCategories->findAll()->order('name ASC')->fetchPairs('id', 'name'));

        $this->addColumn('active', 'Aktivní')
            ->setBooleanFilter()
            ->setRendererx(function ($row) {
                $el = Html::el('span')->addClass('badge');
                if ($row['active'])
                $el->addClass('alert-success')->setText('Ano');
                else
                $el->addClass('alert-danger')->setText('Ne');

                return $el;
            });

        $this->addColumn('price', 'Cena')
            ->setRendererx(function ($row) {
                return $row['price'] . ' Kč';
            });

        if ($this->presenter->user->isAllowed('Product', 'edit')) {
            $this->addButton('edit', 'Upravit')
                ->setText('Upravit')
                ->setClass('btn-primary btn-xs')
                ->setIcon('fa fa-fw fa-pencil')
                ->setAjax(false)
                ->setLink(function ($row) use ($presenter) {
                    return $presenter->link('Product:edit', $row['id']);
                });
        }

        if ($this->presenter->user->isAllowed('Product', 'review')) {
            $this->addButton('review', 'Recenze')
                ->setText('Recenze')
                ->setClass('btn-info btn-xs')
                ->setIcon('fa fa-fw fa-star')
                ->setAjax(false)
                ->setLink(function ($row) use ($presenter) {
                    return $presenter->link('Product:review', $row['id']);
                });
        }

        if ($this->presenter->user->isAllowed('Product', 'delete')) {
            $this->addButton('delete', 'Smazat')
                ->setText('Smazat')
                ->setClass('btn-danger btn-xs')
                ->setIcon('fa fa-fw fa-trash-o')
                ->setLink(function ($row) {
                    return $this->link('delete!', $row['id']);
                })
                ->setConfirmationDialog('Určitě chcete odstranit tento produkt?');

            $this->addAction('delete', 'Smazat')
                ->setConfirmationDialog('Určitě chcete vybrané produkty smazat?')
                ->setCallback(function ($id) {
                    return $this->handleDelete($id);
                });
        }
    }

    /**
	 * @param $id
	 */
    public function handleDelete($id)
    {
        if (!$this->presenter->user->isAllowed('Product', 'delete')) {
            $this->flashMessage('Nemáte dostatečné oprávnění na tuto akci.', 'danger');
            $this->presenter->redirect('this');
        }

        $result = $this->products->delete($id);

        if (!$result)
        $this->flashMessage('Vybraný produkt neexistuje.', 'danger');
        elseif ($result == 1)
        $this->flashMessage('Produkt byl úspěšně smazán.', 'success');
        else
        $this->flashMessage('Vybrané produkty byly úspěšně smazány.', 'success');

        $this->presenter->redirect('this');
    }
}
