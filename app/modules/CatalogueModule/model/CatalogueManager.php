<?php

namespace CMS\Model;


use Nette\Utils\Finder;
use Nette\Utils\Image;
use CMS\Model\CatalogueImageManager;
use CMS\Model\CatalogueSizeManager;

/**
 * Class CatalogueManager
 * @package CMS\Model
 */
class CatalogueManager extends BaseManager
{

    /**
     * @var array
     */
    const CATEGORIES = [
        0 => 'Svatební šaty',
		1 => 'Šaty pro družičky',
		2 => 'Svrchníky nevěsty',
		3 => 'Svrchníky družičky',
		4 => 'Závoje',
		5 => 'Společenské šaty',
		6 => 'Svatební šaty na míru',
	];

	const CATEGORY_SLUG = [
		0 => 'svatebni-saty',
		1 => 'saty-pro-druzicky',
		2 => 'svrchniky-nevesty',
		3 => 'svrchniky-druzicky',
		4 => 'zavoje',
		5 => 'spolecenske-saty',
		6 => 'svatebni-saty-na-miru',
	];

    /**
     * @var array
     */
    const SHAPES = [
        0 => 'Áčkové',
        1 => 'Antické',
        2 => 'Princezna',
        3 => 'Ryba',
    ];

    /**
     * @var array
     */
    const COLORS = [
        0 => 'Bílá',
        1 => 'Ivory',
        2 => 'Šampaň',
        3 => 'Růžové',
		4 => 'Jiná barva',

		5 => 'Smetanová',
		6 => 'Slonová kost',
		7 => 'Pudrová',
		8 => 'Vícebarevné',
    ];

    /**
     * @var array
     */
    const TRENDS = [
        2 => 'Dlouhý rukáv',
		3 => 'Dvoudílné',
        4 => 'Krátké',
        9 => 'Netradiční doplněk',
		10 => 'Boho',
		11 => 'Krajkové',
		12 => 'Těhotenské',
		13 => 'Pro plnoštíhlé',
		14 => 'Jednoduché',
    ];

    /**
     * @var string
     */
    protected $tableName = 'catalogue';

    /**
	 * @var string
	 */
	protected $path;

	/**
	 * @var string
	 */
	protected $cabinPath;

	/**
	 * @var CatalogueImageManager
	 */
	protected $images;

	/**
	 * @var CatalogueSizeManager
	 */
	protected $sizes;

	public function getCategoryIDBySlug($slug)
	{
		return array_search($slug, self::CATEGORY_SLUG);
	}

	public function getCategorySlugByID($id)
	{
		return self::CATEGORY_SLUG[$id];
	}

    /**
	 * @param $path
	 */
    public function setImagesPath($path)
    {
        $this->path = $path;
	}

	/**
	 * @param $path
	 */
	public function setCabinPath($path)
	{
		$this->cabinPath = $path;
	}

	/**
	 * @param CatalogueImageManager $images
	 */
	public function setCatalogueImages(CatalogueImageManager $images)
	{
		$this->images = $images;
	}

	/**
	 * @param CatalogueSizeManager $sizes
	 */
	public function setCatalogueSizes(CatalogueSizeManager $sizes)
	{
		$this->sizes = $sizes;
	}

	public function saveSizes($catalogueID, $sizes)
	{
		$this->sizes->findAll()->where('catalogue_id', $catalogueID)->delete();

		foreach ( $sizes as $size ) {
			$this->sizes->createRow([
				'catalogue_id' => $catalogueID,
				'size_id' => $size,
			]);
		}
	}

	/**
	 * @param $galleryID
	 * @return mixed
	 */
	public function getImages($galleryID)
	{
		return $this->images->findAll()->where('catalogue_id', $galleryID)->order('order DESC');
	}

	/**
	 * @param $catalogueID
	 * @param $images
	 * @param $watermarkPosition
	 * @throws \Nette\Utils\UnknownImageFileException
	 */
	public function saveImages($catalogueID, $images)
	{
		if ( !is_dir($this->path) )
			mkdir($this->path);

		if ( !is_dir($this->path . '/' . $catalogueID) )
			mkdir($this->path . '/' . $catalogueID);

		$maxOrder = $this->images->findAll()->where('catalogue_id', $catalogueID)->order('order DESC')->limit(1)->fetch();

		if ( !$maxOrder )
			$maxOrder = 1;
		else
			$maxOrder = $maxOrder->order;

		foreach ( $images as $image ) {

			if ( $image->isImage() ) {
				$imageName = $image->getSanitizedName();

				while ( file_exists($this->path . '/' . $catalogueID . '/' . $imageName) )
					$imageName = 'x' . $imageName;

                $image->move($this->path . '/' . $catalogueID . '/' . $imageName);

				$this->images->createRow([
					'client_id'  => $this->clientID->getID(),
					'catalogue_id' => $catalogueID,
					'name'       => $imageName,
					'order'      => ++$maxOrder
				]);
			}
		}
	}

	/**
	 * @param $catalogueID
	 * @param $images
	 * @return bool
	 */
	public function updateImagesOrder($catalogueID, $images)
	{
		$images = array_reverse($images);
		$order = 1;
		foreach ( $images as $imageID ) {
			$this->images->findAll()->where('catalogue_id', $catalogueID)->where('id', $imageID)->update(['order' => $order]);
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

		$dirPath = $this->path . '/' . $image->catalogue_id;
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

		$images = Finder::findFiles($image->name)->from($this->path . '/' . $image->catalogue_id);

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
			$this->images->findAll()->where('catalogue_id', $id)->delete();

			foreach ( $catalogue as $article ) {
				$article->related('catalogue_size')->delete();
				$article->related('favorite_catalogue')->delete();

				$dir = $this->path . '/' . $article->id;

				if(file_exists($dir)) 
				{
					$dirContent = Finder::find('*')->from($dir)->childFirst();

					foreach ( $dirContent as $file )
						if ( $file->isDir() )
							@rmdir($file->getPathname());
						else
							@unlink($file->getPathname());

					@rmdir($dir);
				}

				if ( $article->cabin ) {
					$this->deleteCabinImage($article->id);
				}
			}


			$catalogue->delete();

			$this->getConnection()->commit();

			return $count;

		} catch ( \PDOException $e ) {
			$this->getConnection()->rollBack();
		}
	}

	/**
	 * @param $image
	 * @return null|string
	 */
	public function saveCabinImage($image)
	{
		if ( !is_dir($this->cabinPath) )
			mkdir($this->cabinPath);

		if ( $image->isImage() ) {
			$imageName = $image->getSanitizedName();

			while ( file_exists($this->cabinPath . '/' . $imageName) )
				$imageName = 'x' . $imageName;

			$image->move($this->cabinPath . '/' . $imageName);
		} else
			return null;

		return $imageName;
	}

	/**
	 * @param $articleID
	 */
	public function deleteCabinImage($productID)
	{
		$product = $this->findAll()->where('id = ?', $productID)->fetch();

		if ( !$product )
			return;

		if ( $product->cabin ) {

			@unlink($this->cabinPath . '/' . $product->cabin);

			$images = Finder::findFiles($product->cabin)->from($this->cabinPath);

			foreach ( $images as $image )
				@unlink($image->getPathname());

			$product->update(['cabin' => null]);
		}
	}
}
