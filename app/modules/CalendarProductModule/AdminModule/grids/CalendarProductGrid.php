<?php

namespace CMS\AdminModule\Grids;


use CMS\Model\CalendarProductManager;
use Nette\Utils\Html;
use NiftyGrid\DataSource\NDataSource;
use NiftyGrid\Grid;

/**
 * Class CalendarProductGrid
 * @package CMS\AdminModule\Grids
 */
class CalendarProductGrid extends Grid
{

    /** @var CalendarProductManager */
    protected $products;

    /**
	 * @param CalendarProductManager $products
	 */
    public function __construct(CalendarProductManager $products)
    {
        parent::__construct();
        $this->products = $products;
    }

    /**
	 * @param $presenter
	 */
    protected function configure($presenter)
    {
        $source = new NDataSource($this->products->findAll()->select('calendar_product.id, calendar_product.name, calendar_product.active, calendar_product.price'));
        $this->setDataSource($source);

        $this->setPerPageValues([10, 20, 40]);

        $this->setDefaultOrder('calendar_product.id DESC');

        $this->addColumn('name', 'Název')
            ->setRendererx(function ($row) {
                return Html::el('a')->setHref($this->presenter->link('CalendarProduct:edit', $row['id']))->setText($row['name']);
            })
            ->setTableName('calendar_product.name')
            ->setTextFilter();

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

        if ($this->presenter->user->isAllowed('CalendarProduct', 'edit')) {
            $this->addButton('edit', 'Upravit')
                ->setText('Upravit')
                ->setClass('btn-primary btn-xs')
                ->setIcon('fa fa-fw fa-pencil')
                ->setAjax(false)
                ->setLink(function ($row) use ($presenter) {
                    return $presenter->link('CalendarProduct:edit', $row['id']);
                });
        }


        if ($this->presenter->user->isAllowed('CalendarProduct', 'delete')) {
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
        if (!$this->presenter->user->isAllowed('CalendarProduct', 'delete')) {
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
