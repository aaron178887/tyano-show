<?php

namespace CMS\Model;

use Nette\Utils\Finder;
use Nette\Utils\Image;

/**
 * Class GalleryManager
 * @package CMS\Model
 */
class GalleryManager extends BaseManager
{

	/**
	 * @var string
	 */
	protected $tableName = 'gallery';

	/**
	 * @var GalleryImageManager
	 */
	protected $images;

	/**
	 * @var string
	 */
	protected $path;

	/**
	 * @var string
	 */
	protected $watermarkPath;

	/**
	 * @param GalleryImageManager $images
	 */
	public function setGalleryImages(GalleryImageManager $images)
	{
		$this->images = $images;
	}

	/**
	 * @param $path
	 */
	public function setImagesPath($path)
	{
		$this->path = $path;
	}

	/**
	 * @param $watermarkPath
	 */
	public function setWatermarkPath($watermarkPath)
	{
		$this->watermarkPath = $watermarkPath;
	}

	/**
	 * @param $galleryID
	 * @return mixed
	 */
	public function getImages($galleryID)
	{
		return $this->images->findAll()->where('gallery_id', $galleryID)->order('order DESC');
	}

	/**
	 * @param $galleryID
	 * @param $images
	 * @param $watermarkPosition
	 * @throws \Nette\Utils\UnknownImageFileException
	 */
	public function saveImages($galleryID, $images, $watermarkPosition)
	{

		if ( !is_dir($this->path) )
			mkdir($this->path);

		if ( !is_dir($this->path . '/' . $galleryID) )
			mkdir($this->path . '/' . $galleryID);

		$maxOrder = $this->images->findAll()->where('gallery_id', $galleryID)->order('order DESC')->limit(1)->fetch();

		if ( !$maxOrder )
			$maxOrder = 1;
		else
			$maxOrder = $maxOrder->order;

		if ( file_exists($this->watermarkPath) )
			$watermark = Image::fromFile($this->watermarkPath);
		else
			$watermark = null;

		foreach ( $images as $image ) {

			if ( $image->isImage() ) {
				$imageName = $image->getSanitizedName();

				while ( file_exists($this->path . '/' . $galleryID . '/' . $imageName) )
					$imageName = 'x' . $imageName;

				if ( $watermark && $watermarkPosition != 'none' ) {
					$image = $image->toImage();

					$widthMidPos = intval(($image->width / 2) - ($watermark->width / 2));
					$heightMidPos = intval(($image->height / 2) - ($watermark->height / 2));

					if ( $watermarkPosition === 'lefttop' )
						$image->place($watermark, 0, 0);
					if ( $watermarkPosition === 'top' )
						$image->place($watermark, $widthMidPos, 0);
					if ( $watermarkPosition === 'righttop' )
						$image->place($watermark, $image->width - $watermark->width, 0);
					if ( $watermarkPosition === 'left' )
						$image->place($watermark, 0, $heightMidPos);
					if ( $watermarkPosition === 'center' )
						$image->place($watermark, $widthMidPos, $heightMidPos);
					if ( $watermarkPosition === 'right' )
						$image->place($watermark, $image->width - $watermark->width, $heightMidPos);
					if ( $watermarkPosition === 'leftbottom' )
						$image->place($watermark, 0, $image->height - $watermark->height);
					if ( $watermarkPosition === 'bottom' )
						$image->place($watermark, $widthMidPos, $image->height - $watermark->height);
					if ( $watermarkPosition === 'rightbottom' )
						$image->place($watermark, $image->width - $watermark->width, $image->height - $watermark->height);

					$image->save($this->path . '/' . $galleryID . '/' . $imageName);
				}
				else {
					$image->move($this->path . '/' . $galleryID . '/' . $imageName);
				}


				$this->images->createRow([
					'client_id'  => $this->clientID->getID(),
					'gallery_id' => $galleryID,
					'name'       => $imageName,
					'order'      => ++$maxOrder
				]);
			}
		}
	}

	/**
	 * @param $galleryID
	 * @param $images
	 * @return bool
	 */
	public function updateImagesOrder($galleryID, $images)
	{
		$images = array_reverse($images);
		$order = 1;
		foreach ( $images as $imageID ) {
			$this->images->findAll()->where('gallery_id', $galleryID)->where('id', $imageID)->update(['order' => $order]);
			$order++;
		}

		return true;
	}

	/**
	 * @param $id
	 * @param array $description
	 * @return bool
	 */
	public function editImage($id, array $description)
	{
		$image = $this->images->findAll()->where('id', $id)->fetch();

		if ( !$image )
			return false;

		$this->images->findAll()->where('id', $id)->update($description);

		return true;
	}

	/**
	 * @param $id
	 * @return bool
	 * @throws \Nette\Utils\UnknownImageFileException
	 */
	public function rotateImage($id)
	{
		$image = $this->images->findAll()->where('id', $id)->fetch();

		if ( !$image )
			return false;

		$dirPath = $this->path . '/' . $image->gallery_id;
		$imagePath = $dirPath . '/' . $image->name;

		ini_set('gd.jpeg_ignore_warning', 1);
		$img = Image::fromFile($imagePath);
		$img->rotate(-90, 0);

		$images = Finder::findFiles($image->name)->from($dirPath);

		foreach ( $images as $imageFile )
			@unlink($imageFile->getPathname());

		$img->save($imagePath);

		$image->update(['version' => $image->version + 1]);

		return true;
	}

	/**
	 * @param $id
	 * @return bool
	 */
	public function deleteImage($id)
	{
		$image = $this->images->findAll()->where('id', $id)->fetch();

		if ( !$image )
			return false;

		$images = Finder::findFiles($image->name)->from($this->path . '/' . $image->gallery_id);

		foreach ( $images as $image )
			@unlink($image->getPathname());

		$this->images->findAll()->where('id', $id)->delete();

		return true;
	}

	/**
	 * @param $id
	 * @return int
	 */
	public function delete($id)
	{
		try {
			$count = $this->findAll()->where('id', $id)->count('*');

			$this->getConnection()->beginTransaction();

			$galleries = $this->findAll()->where('id', $id);
			$this->images->findAll()->where('gallery_id', $id)->delete();

			foreach ( $galleries as $gallery ) {
				$dir = $this->path . '/' . $gallery->id;

				$dirContent = Finder::find('*')->from($dir)->childFirst();
				foreach ( $dirContent as $file )
					if ( $file->isDir() )
						@rmdir($file->getPathname());
					else
						@unlink($file->getPathname());

				@rmdir($dir);
			}


			$galleries->delete();

			$this->getConnection()->commit();

			return $count;

		} catch ( \PDOException $e ) {
			$this->getConnection()->rollBack();
		}
	}
}
