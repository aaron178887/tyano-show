<?php

namespace CMS\AdminModule\Grids;


use CMS\Model\CatalogueManager;
use Nette\Utils\Html;
use NiftyGrid\DataSource\NDataSource;
use NiftyGrid\Grid;

/**
 * Class CatalogueGrid
 * @package CMS\AdminModule\Grids
 */
class CatalogueGrid extends Grid
{

    /** @var CatalogueManager */
    protected $catalogue;

    /**
	 * @param CatalogueManager $catalogue
	 */
    public function __construct(CatalogueManager $catalogue)
    {
        parent::__construct();
        $this->catalogue = $catalogue;
    }

    /**
	 * @param $presenter
	 */
    protected function configure($presenter)
    {
        $source = new NDataSource($this->catalogue->findAll()->select('catalogue.id, catalogue.name, catalogue.active, catalogue.category, catalogue.cabin, catalogue.sale'));
        $this->setDataSource($source);

        $this->setPerPageValues([10, 20, 40]);

        $this->setDefaultOrder('catalogue.id DESC');

        $this->addColumn('name', 'Název')
            ->setRendererx(function ($row) {
                return Html::el('a')->setHref($this->presenter->link('Catalogue:edit', $row['id']))->setText($row['name']);
            })
            ->setTableName('catalogue.name')
            ->setTextFilter();

        $this->addColumn('category', 'Kategorie')
            ->setRendererx(function ($row) {
                return CatalogueManager::CATEGORIES[$row['category']];
            })
            ->setSelectFilter(CatalogueManager::CATEGORIES);

        $this->addColumn('cabin', 'iKabinka')
            ->setRendererx(function ($row) {
                $el = Html::el('span')->addClass('badge');
                if ($row['cabin'])
                    $el->addClass('alert-success')->setText('Ano');
                else
                    $el->addClass('alert-danger')->setText('Ne');

                return $el;
            });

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

        $this->addColumn('sale', 'Výprodej')
            ->setBooleanFilter()
            ->setRendererx(function ($row) {
                $el = Html::el('span')->addClass('badge');
                if ($row['sale'])
                    $el->addClass('alert-success')->setText('Ano');
                else
                    $el->addClass('alert-danger')->setText('Ne');

                return $el;
            });

        if ($this->presenter->user->isAllowed('Catalogue', 'edit')) {
            $this->addButton('edit', 'Upravit')
                ->setText('Upravit')
                ->setClass('btn-primary btn-xs')
                ->setIcon('fa fa-fw fa-pencil')
                ->setAjax(false)
                ->setLink(function ($row) use ($presenter) {
                    return $presenter->link('Catalogue:edit', $row['id']);
                });
        }


        if ($this->presenter->user->isAllowed('Catalogue', 'delete')) {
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
        if (!$this->presenter->user->isAllowed('Catalogue', 'delete')) {
            $this->flashMessage('Nemáte dostatečné oprávnění na tuto akci.', 'danger');
            $this->presenter->redirect('this');
        }

        $result = $this->catalogue->delete($id);

        if (!$result)
        $this->flashMessage('Vybraný produkt neexistuje.', 'danger');
        elseif ($result == 1)
        $this->flashMessage('Produkt byl úspěšně smazán.', 'success');
        else
        $this->flashMessage('Vybrané produkty byly úspěšně smazány.', 'success');

        $this->presenter->redirect('this');
    }
}
