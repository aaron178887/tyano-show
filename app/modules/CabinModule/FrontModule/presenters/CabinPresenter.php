<?php

namespace CMS\FrontModule\Presenters;

use Nifty\Form\Form;
use Nette\Utils\Image;
use Tracy\Debugger;

/**
 * Class CabinPresenter
 * @package CMS\FrontModule\Presenters
 */
class CabinPresenter extends BasePresenter
{

	/** @var string */
	protected $path;

	public function startup()
	{
		parent::startup();

		$this->path = $this->context->parameters['moduleParams']['cabin']['imagePath'];
	}

	/**
	 * @param null $id
	 */
	public function renderDefault($id = null)
	{
		$this->template->cabinPath = $this->path;
		$this->template->photo = $this->cabinSection->photo;

		$this->template->cabinPath = $this->context->parameters['moduleParams']['catalogue']['cabinPath'];
		$this->template->products = $this->catalogue->findAll()
			->where('id IN ?', $this->cabinSection->products);

		$this->template->cabinPage = $this->pages->findOneBy(['id' => 6]);
	}

	public function handleCabinRemove($productID)
	{
		$key = array_search($productID, $this->cabinSection->products);

		if ($key !== false) {
			unset($this->cabinSection->products[$key]);
		}

		if (isset($this->cabinSection->coords[$productID])) {
			unset($this->cabinSection->coords[$productID]);
		}

		$this->redrawControl();
	}

	public function handleSavePreview($productID, $coords)
	{
		if (!isset($this->cabinSection->coords))
			$this->cabinSection->coords = [];

		$this->cabinSection->coords[$productID] = $coords;

		$this->template->activeProduct = $productID;

		$this->redrawControl();
	}

	protected function generatePdf($products = [])
	{
		$template = $this->templateFactory->createTemplate();
		$cabinPath = $this->context->parameters['moduleParams']['catalogue']['cabinPath'];

		$p = [];

		foreach ($products as $productID) {
			$product = $this->catalogue->findOneBy(['id' => $productID]);

			if (!$product->cabin) {
				continue;
			}

			if (isset($this->cabinSection->coords[$productID]) && $this->cabinSection->coords[$productID] != 'undefined') {
				$coords = json_decode($this->cabinSection->coords[$productID])->points;

				$left = $coords[0];
				$top = $coords[1] + 8;
				$width = $coords[2] - $coords[0];
				$height = $coords[3] - $coords[1];
			} else {
				$left = $top = 0;
				$width = $height = 300;
			}

			$productImg = Image::fromFile($cabinPath . '/' . $product->cabin);
			$productImg->resize($width, $height, Image::FIT);

			$img = Image::fromFile($this->cabinSection->photo);
			$img->place($productImg, $left, $top);

			$p[$productID]['info'] = $product;
			$p[$productID]['img'] = $img;
		}

		$template->setFile(__DIR__ . '/../templates/pdf.latte');
		$template->products = $p;

		$pdf = new \Mpdf\Mpdf([
			'dpi' => 72,
			'img_dpi' => 72,
		]);
		ini_set("pcre.backtrack_limit", "10000000");
		$pdf->writeHTML((string) $template);

		return $pdf;
	}

	public function handlePrint()
	{
		if (!$this->cabinSection->photo) {
			$this->flashMessage('Nejdřív musíte nahrát fotografii postavy.', 'error');
			$this->redirect('this');
		}

		if (!count($this->cabinSection->products)) {
			$this->flashMessage('Nejdřív musíte vybrat šaty do iKabinky.', 'error');
			$this->redirect('this');
		}

		$this->generatePdf($this->cabinSection->products)
			->Output('nahled-satu.pdf', 'D');
		$this->terminate();
	}

	protected function createComponentFileForm()
	{
		$form = new Form();

		$form->addUpload('image')
			->setRequired(true)
			->addRule(Form::IMAGE, 'Vložte fotografii k nahrání');

		$form->onSuccess[] = $this->fileFormSubmitted;

		return $form;
	}

	public function fileFormSubmitted($form, $values)
	{
		$image = $values->image;

		if (!is_dir($this->path))
			@mkdir($this->path);

		if ($image->isImage()) {
			$imageName = $image->getSanitizedName();
			$image_new = $image->toImage();

			$this->rotate_image($image, $image_new);

			while (file_exists($this->path . '/' . $imageName))
				$imageName = 'x' . $imageName;

			$finalPath = $this->path . '/' . $imageName;
			$image_new->save($finalPath);

			if ($this->cabinSection->photo) {
				@unlink($this->cabinSection->photo);
			}

			$this->cabinSection->photo = $finalPath;
		}

		$this->flashMessage('Fotografie byla úspěšně nahrána.', 'ok');
		$this->redirect('this');
	}


	function rotate_image($file, $image)
	{

		$ex = @exif_read_data($file, 'EXIF');

		if (!empty($ex['Orientation'])) {
			switch ($ex['Orientation']) {
				case 8:
					$image->rotate(90, 0);
					break;
				case 3:
					$image->rotate(180, 0);
					break;
				case 6:
					$image->rotate(-90, 0);
					break;
			}
		}
	}
}
