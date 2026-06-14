<?php

namespace CMS\Model;


use Nette\Utils\Finder;
use Nette\Utils\Image;

/**
 * Class ProductManager
 * @package CMS\Model
 */
class ProductManager extends BaseManager
{

    /**
     * @var string
     */
	protected $tableName = 'product';
	
	/**
     * @var array
     */
    const CUSTOM_CALENDARS_ID = [
		11,
		12,
	];

	/**
     * @var array
     */
	const CUSTOM_CALENDAR_PRICE = 810;
	
	/**
     * @var array
     */
    const CUSTOM_CALENDAR_PRICE_NO_VAT = 669.42;


    /**
	 * @var string
	 */
    protected $path;

    /**
	 * @param $path
	 */
    public function setImagesPath($path)
    {
        $this->path = $path;
    }

	/**
	 * @param ProductImagesManager $images
	 */
	public function setProductImages(ProductImageManager $images)
	{
		$this->images = $images;
	}

	/**
	 * @param $productID
	 * @return mixed
	 */
	public function getImages($productID)
	{
		return $this->images->findAll()->where('product_id', $productID)->order('order DESC');
	}

	/**
	 * @param $productID
	 * @param $images
	 * @throws \Nette\Utils\UnknownImageFileException
	 */
	public function saveImages($productID, $images)
	{
		if ( !is_dir($this->path) )
			mkdir($this->path);

		if ( !is_dir($this->path . '/' . $productID) )
			mkdir($this->path . '/' . $productID);

		$maxOrder = $this->images->findAll()->where('product_id', $productID)->order('order DESC')->limit(1)->fetch();

		if ( !$maxOrder )
			$maxOrder = 1;
		else
			$maxOrder = $maxOrder->order;

		foreach ( $images as $image ) {

			if ( $image->isImage() ) {
				$imageName = $image->getSanitizedName();

				while ( file_exists($this->path . '/' . $productID . '/' . $imageName) )
					$imageName = 'x' . $imageName;

                $image->move($this->path . '/' . $productID . '/' . $imageName);

				$this->images->createRow([
					'client_id'  => $this->clientID->getID(),
					'product_id' => $productID,
					'name'       => $imageName,
					'order'      => ++$maxOrder
				]);
			}
		}
	}

	/**
	 * @param $productID
	 * @param $images
	 * @return bool
	 */
	public function updateImagesOrder($productID, $images)
	{
		$images = array_reverse($images);
		$order = 1;
		foreach ( $images as $imageID ) {
			$this->images->findAll()->where('product_id', $productID)->where('id', $imageID)->update(['order' => $order]);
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

		$dirPath = $this->path . '/' . $image->product_id;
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

		$images = Finder::findFiles($image->name)->from($this->path . '/' . $image->product_id);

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

			$catalogue = $this->findAll()->where('id', $id);
			$this->images->findAll()->where('product_id', $id)->delete();
			
			foreach ( $catalogue as $article ) {
				$dir = $this->path . '/' . $article->id;

				$dirContent = Finder::find('*')->from($dir)->childFirst();
				foreach ( $dirContent as $file )
					if ( $file->isDir() )
						@rmdir($file->getPathname());
					else
						@unlink($file->getPathname());

				@rmdir($dir);

				$article->related('product_review')->delete();
			}


			$catalogue->delete();

			$this->getConnection()->commit();

			return $count;

		} catch ( \PDOException $e ) {
			$this->getConnection()->rollBack();
		}
    }
	
    public function getAutocompleteProducts($query)
    {
		$products = $this->findAll()
			->where('name LIKE ?', '%' . $query . '%');

		$response = [];
		$response['suggestions'] = [];

		foreach ( $products as $product ) {
			$response['suggestions'][$product->id]['value'] = $product->name;
			$response['suggestions'][$product->id]['id'] = $product->id;
		}

		return $response;
	}
}