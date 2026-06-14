<?php

namespace CMS\FrontModule\Presenters;

use CMS\Model\CatalogueManager;

/**
 * Class SearchPresenter
 * @package CMS\FrontModule\Presenters
 */
class SearchPresenter extends BasePresenter
{

    /** @var CatalogueManager @inject */
    public $catalogue;

    /** @var @persistent */
    public $query;

    /**
	 * @param null $id
	 * @throws \Nette\Application\BadRequestException
	 */
    public function actionDefault($id = null)
    {
        $page = $this->getParameter('page');
        if ( !$page )
            $page = 1;

        $this->template->query = $this->query;

        $catalogue = $this->catalogue->findAll()
            ->where('active', 1)
            ->where('id = ? OR name LIKE ?', $this->query, '%' . $this->query . '%')
            ->order('id DESC');
        $productsCount = (clone $catalogue)->count('*');

        $limit = 12;
        $offset = ($page - 1) * $limit;
        $catalogue->limit($limit,  $offset);

        $this->template->catalogue = $catalogue;
        $this->template->productsCount = $productsCount;
        $this->template->page = $page;
        $this->template->isLastPage = $limit + $offset >= $productsCount;

        $this->template->cataloguePath = $this->context->parameters['moduleParams']['catalogue']['imagesPath'];

        if ( $this->isAjax()) {
            $this->redrawControl();
        }
    }

}