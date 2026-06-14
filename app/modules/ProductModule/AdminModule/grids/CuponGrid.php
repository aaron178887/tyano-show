<?php

namespace CMS\AdminModule\Grids;


use CMS\Model\CuponManager;
use Nette\Utils\Html;
use NiftyGrid\DataSource\NDataSource;
use NiftyGrid\Grid;

/**
 * Class CuponGrid
 * @package CMS\AdminModule\Grids
 */
class CuponGrid extends Grid
{

    /** @var CuponManager */
    protected $cupons;

    /**
	 * @param CuponManager $cupons
	 */
    public function __construct(CuponManager $cupons)
    {
        parent::__construct();
        $this->cupons = $cupons;
    }

    /**
	 * @param $presenter
	 */
    protected function configure($presenter)
    {
        $source = new NDataSource($this->cupons->findAll()->select('cupon.id, cupon.code, cupon.from, cupon.to, cupon.value'));
        $this->setDataSource($source);

        $this->setPerPageValues([10, 20, 40]);

        //$this->setDefaultOrder('product.id ASC');

        $this->addColumn('code', 'Název')
            ->setRendererx(function ($row) {
                return Html::el('a')->setHref($this->presenter->link('Cupon:edit', $row['id']))->setText($row['code']);
            })
            ->setTableName('product.code')
            ->setTextFilter();

        $this->addColumn('value', 'Cena')
            ->setRendererx(function ($row) {
                return $row['value'] . ' %';
            });

        if ($this->presenter->user->isAllowed('Cupon', 'edit')) {
            $this->addButton('edit', 'Upravit')
                ->setText('Upravit')
                ->setClass('btn-primary btn-xs')
                ->setIcon('fa fa-fw fa-pencil')
                ->setAjax(false)
                ->setLink(function ($row) use ($presenter) {
                    return $presenter->link('Cupon:edit', $row['id']);
                });
        }

        if ($this->presenter->user->isAllowed('Cupon', 'delete')) {
            $this->addButton('delete', 'Smazat')
                ->setText('Smazat')
                ->setClass('btn-danger btn-xs')
                ->setIcon('fa fa-fw fa-trash-o')
                ->setLink(function ($row) {
                    return $this->link('delete!', $row['id']);
                })
                ->setConfirmationDialog('Určitě chcete odstranit tento kupón?');

            $this->addAction('delete', 'Smazat')
                ->setConfirmationDialog('Určitě chcete vybrané kupóny smazat?')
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

        $result = $this->cupons->delete($id);

        if (!$result)
        $this->flashMessage('Vybraný produkt neexistuje.', 'danger');
        elseif ($result == 1)
        $this->flashMessage('Produkt byl úspěšně smazán.', 'success');
        else
        $this->flashMessage('Vybrané produkty byly úspěšně smazány.', 'success');

        $this->presenter->redirect('this');
    }
}