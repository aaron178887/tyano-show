<?php


namespace CMS\AdminModule\Components;


use Nette\Application\UI\Control;
use Nette\Utils\Strings;

/**
 * Class MultipleFileUploader
 * @package CMS\AdminModule\Components
 */
class MultipleFileUploader extends Control
{


	protected $input;

	/**
	 * @var string
	 */
	protected $dirPath;

	/**
	 * MultipleFileUploader constructor.
	 * @param $inputID
	 */
	public function __construct($input, $dirPath)
	{
		$this->input = $input;
		$this->dirPath = $dirPath;
	}

	public function handleUploadChunk()
	{
		$upload_handler = new \UploadHandler([
			'image_versions' => [],
			'upload_dir' => $this->dirPath . '/',
			'param_name' => $this->input->name,
			'accept_file_types' => '(.*\.(?!php.*$|js.*$|html.*$|css.*$)[^.]+)',
		]);
		exit();
	}

	/**
	 * @param array $data
	 * @return array
	 */
	public function getFiles($data)
	{
		$files = [];
		if ( isset($data['fileNames']) ) {
			foreach ( $data['fileNames'] as $file ) {
				$files[] = $file;
			}
		}

		$files = array_reverse($files);

		if ( count($files) ) {
			foreach ( $files as $id => $file ) {
				$filePath = $this->dirPath . '/' . $file;
				$files[$id] = new \Nette\Http\FileUpload([
					'name' => basename($filePath),
					'size' => filesize($filePath),
					'tmp_name' => $filePath,
					'error' => UPLOAD_ERR_OK,
				]);
			}
		}

		return $files;
	}

	public function render()
	{
		$this->template->setFile(__DIR__ . '/multipleFileUploader.latte');
		$this->template->render();
	}

	public function renderJS()
	{
		$this->template->setFile(__DIR__ . '/multipleFileUploaderJS.latte');
		$this->template->inputName = $this->input->name;
		$this->template->inputID = $this->input->htmlId;
		$this->template->render();
	}

}
