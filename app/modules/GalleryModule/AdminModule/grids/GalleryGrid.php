<?php

namespace CMS\AdminModule\Grids;


use CMS\Model\GalleryManager;
use NiftyGrid\DataSource\NDataSource;
use NiftyGrid\Grid;

/**
 * Class GalleryGrid
 * @package CMS\AdminModule\Grids
 */
class GalleryGrid extends Grid
{

	/** @var GalleryManager */
	protected $galleries;

	/**
	 * @param GalleryManager $galleries
	 */
	public function __construct(GalleryManager $galleries)
	{
		parent::__construct();
		$this->galleries = $galleries;
	}

	/**
	 * @param $presenter
	 */
	protected function configure($presenter)
	{
		$source = new NDataSource($this->galleries->findAll()->select('gallery.id, gallery.name, gallery.slug, COUNT(DISTINCT(:gallery_image.id)) AS images_count')->group('gallery.id'));
		$this->setDataSource($source);

		$this->setPerPageValues([10, 20, 40]);

		$this->setDefaultOrder('gallery.id DESC');

		$this->addColumn('name', 'Název')
			->setTextFilter();

		$this->addColumn('images_count', 'Počet obrázků v galerii');

		if ( $this->presenter->user->isAllowed('Gallery', 'edit') ){
			$this->addButton('edit', 'Upravit')
				->setText('Upravit')
				->setClass('btn-primary btn-xs')
				->setIcon('fa fa-fw fa-pencil')
				->setAjax(false)
				->setLink(function ($row) use ($presenter) {
					return $presenter->link('Gallery:edit', $row['id']);
				});
		}

		if ( $this->presenter->user->isAllowed('Gallery', 'delete') ){
			$this->addButton('delete', 'Smazat')
				->setText('Smazat')
				->setClass('btn-danger btn-xs')
				->setIcon('fa fa-fw fa-trash-o')
				->setLink(function ($row) {
					return $this->link('delete!', $row['id']);
				})
				->setConfirmationDialog('Určitě chcete odstranit tuto galerii?');

			$this->addAction('delete', 'Smazat')
				->setConfirmationDialog('Určitě chcete vybrané galerie smazat?')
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
		if ( !$this->presenter->user->isAllowed('Gallery', 'delete') ){
			$this->flashMessage('Nemáte dostatečné oprávnění na tuto akci.', 'danger');
			$this->presenter->redirect('this');
		}

		$result = $this->galleries->delete($id);

		if ( !$result )
			$this->flashMessage('Vybraná galerie neexistuje.', 'danger');
		elseif ( $result == 1 )
			$this->flashMessage('Galerie byla úspěšně smazána.', 'success');
		else
			$this->flashMessage('Vybrané galerie byly úspěšně smazány.', 'success');

		$this->presenter->redirect('this');
	}
}
