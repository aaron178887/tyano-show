<?php

namespace CMS\Model;


use Nette\Utils\Finder;

class SlideManager extends BaseManager
{

	protected $tableName = 'slide';


	/**
	 * @var string
	 */
	protected $imagePath;

	/**
	 * @var string
	 */
	protected $imageProductPath;

	/**
	 * @param $imagePath
	 */
	public function setImagePath($imagePath)
	{
		$this->imagePath = $imagePath;
	}

	/**
	 * @param $imageProductPath
	 */
	public function setImageProductPath($imageProductPath)
	{
		$this->imageProductPath = $imageProductPath;
	}

	/**
	 * @param $row
	 * @param $image
	 * @param $imageProduct
	 * @return \Nette\Database\Table\ActiveRow
	 */
	public function save($row, $image, $imageProduct = NULL)
	{
		$slide = null;
		if ( isset($row['id']) ) {
			$slide = $this->findAll()->where('id', $row['id'])->fetch();
		}

		if ( $image && $image->isImage() ) {
			if ( !is_dir($this->imagePath) )
				@mkdir($this->imagePath);

			$name = $image->getSanitizedName();

			if ( $slide && $slide->image ) {
				$this->deleteLogo($slide->image);
			}

			while ( file_exists($this->imagePath . '/' . $name) )
				$name = 'x' . $name;

			$image->move($this->imagePath . '/' . $name);

			$row['image'] = $name;
		}

		if ( $imageProduct && $imageProduct->isImage() ) {
			if ( !is_dir($this->imageProductPath) )
				@mkdir($this->imageProductPath);

			$name = $imageProduct->getSanitizedName();

			if ( $slide && $slide->image_product ) {
				$this->deleteImageProduct($slide->image_product);
			}

			while ( file_exists($this->imageProductPath . '/' . $name) )
				$name = 'x' . $name;

			$imageProduct->move($this->imageProductPath . '/' . $name);

			$row['image_product'] = $name;
		}

		if ( !$slide )
			return $this->createRow($row);
		else {
			$slide->update($row);
			return $slide;
		}
	}

	/**
	 * @param $logoName
	 */
	public function deleteLogo($logoName)
	{
		$images = Finder::findFiles($logoName)->from($this->imagePath);

		foreach ( $images as $image )
			@unlink($image->getPathname());
	}

	/**
	 * @param $imageProductName
	 */
	public function deleteImageProduct($imageProductName)
	{
		$images = Finder::findFiles($imageProductName)->from($this->imageProductPath);

		foreach ( $images as $image )
			@unlink($image->getPathname());
	}

	/**
	 * @param $id
	 * @return bool
	 */
	public function delete($id)
	{
		$slide = $this->findAll()->where('id', $id)->fetch();

		if ( !$slide )
			return false;

		$image = $slide->image;
		if ( $image )
			$this->deleteLogo($image);

		$imageProduct = $slide->image_product;
		if ( $imageProduct )
			$this->deleteImageProduct($imageProduct);

		$slide->delete();
	}

}
