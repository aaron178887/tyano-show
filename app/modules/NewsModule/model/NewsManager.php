<?php

namespace CMS\Model;


use Nette\Utils\Finder;

/**
 * Class NewsManager
 * @package CMS\Model
 */
class NewsManager extends BaseManager
{

	/**
	 * @var string
	 */
	protected $tableName = 'news';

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
	 * @param $image
	 * @return null|string
	 */
	public function saveImage($image)
	{
		if ( !is_dir($this->path) )
			mkdir($this->path);

		if ( $image->isImage() ) {
			$imageName = $image->getSanitizedName();

			while ( file_exists($this->path . '/' . $imageName) )
				$imageName = 'x' . $imageName;

			$image->move($this->path . '/' . $imageName);
		} else
			return null;

		return $imageName;
	}

	/**
	 * @param $imageName
	 */
	protected function deleteImage($imageName)
	{
		@unlink($this->path . '/' . $imageName);

		$images = Finder::findFiles($imageName)->from($this->path);

		foreach ( $images as $image )
			@unlink($image->getPathname());
	}

	/**
	 * @param $articleID
	 */
	public function deleteImageByArticleID($articleID)
	{
		$article = $this->findAll()->where('id = ?', $articleID)->fetch();

		if ( !$article )
			return;

		if ( $article->image ) {
			$this->deleteImage($article->image);
			$article->update(['image' => null]);
		}
	}

	/**
	 * @param $id
	 * @return int
	 */
	public function delete($id)
	{
		$news = $this->findAll()->where('id', $id);

		foreach ( $news as $article )
			if ( $article->image )
				$this->deleteImage($article->image);

		$count = count($news);
		$news->delete();

		return $count;
	}
}
 