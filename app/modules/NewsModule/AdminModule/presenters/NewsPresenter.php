<?php


namespace CMS\AdminModule\Presenters;

use CMS\AdminModule\Components\AjaxSlugGenerator;
use CMS\AdminModule\Grids\NewsGrid;
use CMS\Model\NewsManager;
use Nette\Application\UI\Form;
use Nette\Application\UI\Multiplier;
use Nette\Utils\DateTime;
use Nette\Utils\Strings;

/**
 * Class NewsPresenter
 * @package CMS\AdminModule\Presenters
 */
class NewsPresenter extends SecuredPresenter
{

	/** @var  NewsManager @inject */
	public $news;

	/** @var  \CMS\AdminModule\Components\IAssignItemFactory @inject */
	public $assignItemFactory;

	/** @var  \CMS\AdminModule\Forms\INewsFormFactory @inject */
	public $newsFormFactory;

	public function renderNew()
	{
		$this->renderLocaleSwitcher();
	}


	public function actionNew()
	{
		$this['newsForm']['image']->setRequired('Zadejte obrázek článku.');
	}

	/**
	 * @param $id
	 */
	public function renderEdit($id)
	{
		$article = $this->news->findOneBy(['id' => $id]);

		if ( !$article ) {
			$this->flashMessage('Tato novinka neexistuje!', 'danger');
			$this->redirect('News:default');
		}

		$articleArray = $article->toArray();
		$articleArray['published'] = new DateTime($article['published']);
		$articleArray['published'] = $articleArray['published']->format('j.n.Y G:i');

		$this['newsForm']->setDefaults($articleArray);

		$this->template->newsImagesPath = $this->context->parameters['moduleParams']['news']['imagesPath'];
		$this->template->article = $article;
		$this->renderLocaleSwitcher();
	}

	/**
	 * @param $articleID
	 */
	public function handleDeleteImage($articleID)
	{
		$this->news->deleteImageByArticleID($articleID);

		$this->flashMessage('Obrázek novinky byl úspěšně smazán.', 'success');
		$this->redirect('this');
	}

	/**
	 * @return Multiplier
	 */
	protected function createComponentAjaxSlugGenerator()
	{
		return new Multiplier(function ($locale) {
			$controlName = $this['newsForm']->getControlName('name', $locale);
			$controlSlugName = $this['newsForm']->getControlName('slug', $locale);

			return new AjaxSlugGenerator($this['newsForm'][$controlName]->getHtmlId(), $this['newsForm'][$controlSlugName]->getHtmlId());
		});
	}

	/**
	 * @return \CMS\AdminModule\Forms\NewsForm
	 */
	protected function createComponentNewsForm()
	{
		$form = $this->newsFormFactory->create();

		if ( $this->action === 'new' )
			$form->onSuccess[] = $this->newsFormSubmitted;
		else if ( $this->action === 'edit' )
			$form->onSuccess[] = $this->editNewsFormSubmitted;

		return $form;
	}

	/**
	 * @param Form $form
	 * @throws \Nette\Application\BadRequestException
	 */
	public function newsFormSubmitted(Form $form)
	{
		$values = $form->getValues();

		$values['slug'] = Strings::webalize($values['slug']);

		if ( $this->news->findOneBy(['slug' => $values['slug']]) ) {
			$form->addError('Novinka s tímto odkazem již existuje.');

			return;
		}

		if ( $values['published'] )
			$values['published'] = DateTime::createFromFormat('j.n.Y G:i', $values['published']);
		else
			$values['published'] = new DateTime();

		if ( $values['image'] )
			$values['image'] = $this->news->saveImage($values['image']);
		else
			unset($values['image']);

		$this->news->createRow((array) $values);

		$this->flashMessage('Novinka byla úspěšně vytvořena.', 'success');
		$this->redirect('News:default');
	}

	/**
	 * @param Form $form
	 */
	public function editNewsFormSubmitted(Form $form)
	{
		$values = $form->getValues();

		$values['slug'] = Strings::webalize($values['slug']);

		$id = $this->getParameter('id');
		$values['id'] = $id;

		if ( $this->news->findAll()->where('id != ?', $id)->where('slug', $values['slug'])->count() ) {
			$form->addError('Novinka s tímto odkazem již existuje.');

			return;
		}

		if ( $values['published'] )
			$values['published'] = DateTime::createFromFormat('j.n.Y G:i', $values['published']);
		else
			$values['published'] = new DateTime();

		if ( $values['image'] && $values['image']->isOk() ) {
			$this->news->deleteImageByArticleID($values['id']);
			$values['image'] = $this->news->saveImage($values['image']);
		}
		else
			unset($values['image']);

		$article = $this->news->findOneBy(['id' => $id]);
		$article->update((array) $values);

		$this->flashMessage('Novinka byla úspěšně upravena.', 'success');
		$this->redirect('News:default');
	}

	/**
	 * @return NewsGrid
	 */
	protected function createComponentNewsGrid()
	{
		return new NewsGrid($this->news);
	}

	/**
	 * @return \CMS\AdminModule\Components\AssignItem
	 */
	protected function createComponentAssignItem()
	{
		return $this->assignItemFactory->create($this['newsForm']['content']->getHtmlId());
	}
}