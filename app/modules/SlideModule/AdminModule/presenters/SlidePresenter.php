<?php


namespace CMS\AdminModule\Presenters;

use CMS\Model\SlideManager;
use Nette\Application\UI\Form;

class SlidePresenter extends SecuredPresenter
{

	/** @var  SlideManager @inject */
	public $slides;

	/** @var  \CMS\AdminModule\Forms\ISlideFormFactory @inject */
	public $slideFormFactory;

	public function actionDefault()
	{
		$this->template->slides = $this->slides->findAll()->order('order ASC');
	}

	public function renderNew()
	{
		$this['slideForm']['image']->setRequired('Vyberte obrázek slidu.');

		$this->renderLocaleSwitcher();
	}


	public function renderEdit($id)
	{
		$slide = $this->slides->findOneBy(['id' => $id]);

		if ( !$slide ) {
			$this->flashMessage('Tento slide neexistuje!', 'danger');
			$this->redirect('Slide:default');
		}

		$this['slideForm']->setDefaults($slide->toArray());

		$this->template->slide = $slide;
		$this->template->imagePath = $this->context->parameters['moduleParams']['slide']['imagePath'];
		$this->template->imageProductPath = $this->context->parameters['moduleParams']['slide']['imageProductPath'];

		$this->renderLocaleSwitcher();
	}

	public function handleReorder(array $values)
	{
		if ( $this->isAjax() ) {

			$order = 1;

			foreach ( $values as $value ) {
				$this->slides->findOneBy(['id' => $value['id']])->update(['order' => $order++]);
			}

			$this->flashMessage('Pořadí slidů bylo úspěšně upraveno.', 'success');
			$this->redrawControl('flash');
			$this->redrawControl('slides');
		}
	}

	/**
	 * @param $id
	 */
	public function handleDelete($id)
	{
		if ( !$this->user->isAllowed('Slide', 'delete') ) {
			$this->flashMessage('na tuto akci nemáte dostatečné oprávnění.', 'danger');
			$this->redirect('accessDenied');
		}

		$this->slides->delete($id);

		$this->flashMessage('Slide byl úspěšně smazán.', 'success');
		$this->redirect('this');
	}

	protected function createComponentSlideForm()
	{
		$form = $this->slideFormFactory->create();

		if ( $this->action === 'new' )
			$form->onSuccess[] = $this->slideFormSubmitted;
		else if ( $this->action === 'edit' )
			$form->onSuccess[] = $this->editSlideFormSubmitted;

		return $form;
	}

	public function slideFormSubmitted(Form $form, $values)
	{
		$row = (array) $values;
		unset($row['image'], $row['image_product']);

		$maxOrder = $this->slides->findAll()
			->order('order DESC')
			->limit(1)
			->fetch();

		if ( $maxOrder )
			$row['order'] = $maxOrder->order + 1;
		else
			$row['order'] = 1;

		$this->slides->save($row, $values->image, ($values->image_product ? $values->image_product : NULL));

		$this->flashMessage('Slide byl úspěšně vytvořen.', 'success');
		$this->redirect('Slide:default');
	}

	public function editSlideFormSubmitted(Form $form, $values)
	{
		$row = (array) $values;
		unset($row['image'], $row['image_product']);

		$id = $this->getParameter('id');
		$row['id'] = $id;

		$this->slides->save($row, $values->image, ($values->image_product ? $values->image_product : NULL));

		$this->flashMessage('Slide byl úspěšně upraven.', 'success');
		$this->redirect('Slide:default');
	}
}
