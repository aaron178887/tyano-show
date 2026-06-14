<?php

namespace CMS\FrontModule\Presenters;

use CMS\FrontModule\Components\FrontPaginator;
use CMS\Model\CategoryManager;
use CMS\Model\PageManager;

/**
 * Class CategoryPresenter
 * @package CMS\FrontModule\Presenters
 */
class CategoryPresenter extends BasePresenter
{

	/** @var CategoryManager @inject */
	public $categories;

	/** @var PageManager @inject */
	public $pages;

	/**
	 * @var mixed
	 */
	protected $currentPages;

	/** @var  \CMS\FrontModule\Components\IContentRendererFactory @inject */
	public $contentRendererFactory;

	/**
	 * @param null $id
	 * @throws \Nette\Application\BadRequestException
	 */
	public function actionDefault($id = null)
	{
		if ( $id ) {
			$category = $this->categories->findAll()->where(['slug' => $id])->fetch();

			if ( !$category )
				throw new \Nette\Application\BadRequestException('Kategorie nebyla nalezena.');

			$this->template->category = $category;

			$this->doResourceRoutine($category);
		}

		$this['paginator']->paginator->itemsPerPage = 10;

		$currentDateTime = new \Nette\Utils\DateTime();

		$pagesCount = $this->pages->findAll()
			->where('active = ?', true)
			->where('published <= ?', $currentDateTime);

		if ( $id )
			$pagesCount->where('category_id = ?', $category->id);

		$this['paginator']->paginator->itemCount = $pagesCount->count('*');

		$pages = $this->pages->findAll()
			->where('active = ?', true)
			->where('published <= ?', $currentDateTime)
			->order('published DESC')
			->limit($this['paginator']->paginator->itemsPerPage, $this['paginator']->paginator->offset);

		if ( $id )
			$pages->where('category_id = ?', $category->id);

		$this->template->pages = $this->currentPages = $pages;
	}

	/**
	 * @return FrontPaginator
	 */
	protected function createComponentPaginator()
	{
		$paginator = new FrontPaginator();

		return $paginator;
	}

	/**
	 * @return \Nette\Application\UI\Multiplier
	 */
	protected function createComponentContentRenderer()
	{
		return new \Nette\Application\UI\Multiplier(function ($id) {
			return $this->contentRendererFactory->create($this->currentPages[$id]->content);
		});
	}
}
