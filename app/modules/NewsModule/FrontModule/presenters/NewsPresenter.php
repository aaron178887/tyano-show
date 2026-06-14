<?php

namespace CMS\FrontModule\Presenters;

use CMS\Model\NewsManager;

/**
 * Class NewsPresenter
 * @package CMS\FrontModule\Presenters
 */
class NewsPresenter extends BasePresenter
{

	/** @var NewsManager @inject */
	public $news;

	/** @var  \CMS\FrontModule\Components\IContentRendererFactory @inject */
	public $contentRendererFactory;

	/**
	 * @var string
	 */
	protected $content;

	/**
	 * @param null $id
	 * @throws \Nette\Application\BadRequestException
	 */
	public function actionDefault($id = null, $includeHistory = false)
	{
		if ( $id ) 
		{
			$slugCol = $this->localeManager->getColumnName('slug');
			$article = $this->news->findAll()
				->where("$slugCol = ? OR slug = ?", $id, $id)
				->where(['active' => true])
				->where('published <= ?', new \Nette\Utils\DateTime())
				->fetch();

			if ( !$article )
				throw new \Nette\Application\BadRequestException('Článek nebyl nalezen.');

			$this->content = $this->columnTranslator->transCol($article, 'content');
			$this->template->article = $article;

			$this->setView('detail');
			$this->doResourceRoutine($article);
		}
		else
		{
			$pageContent = $this->pages->findAll()
				->where("slug = ?", 'blog')
				->where(['active' => true])
				->fetch();

			if ( !$pageContent )
				throw new \Nette\Application\BadRequestException('Stránka nebyla nalezena.');

			$this->template->pageContent = $pageContent;
			
			$page = $this->getParameter('page');
			if (!$page)
				$page = 1;

			$articles = $this->news->findAll()
				->where('active', true)
				->where('published <= ?', new \Nette\Utils\DateTime())
				->order('published DESC');

			$articlesCount = (clone $articles)->count('*');

			$limit = 12;
			$offset = ($page - 1) * $limit;
	
			if ($includeHistory) 
			{
				$articles->limit($page * $limit);
			} 
			else 
			{	
				$articles->limit($limit, $offset);
			}

			$this->template->articles = $articles;
			$this->template->productsCount = $articlesCount;
			$this->template->page = $page;
			$this->template->isLastPage = $limit + $offset >= $articlesCount;

			if ($this->isAjax()) {
				$this->redrawControl();
			}
		}
	}

	/**
	 * @return \CMS\FrontModule\Components\ContentRenderer
	 */
	public function createComponentContentRenderer()
	{
		return $this->contentRendererFactory->create($this->content);
	}
}
