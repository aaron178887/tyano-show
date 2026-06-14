<?php

namespace CMS\Common;


use Latte\Compiler;
use Latte\MacroNode;
use Latte\Macros\MacroSet;
use Latte\PhpWriter;
use Nette\Utils\Image;

/**
 * Class ImageProvider
 * @package CMS\Common
 */
class ImageProvider extends MacroSet
{

	/**
	 * @param Compiler $compiler
	 */
	public static function install(Compiler $compiler)
	{
		$me = new static($compiler);

		$me->addMacro('img', [$me, 'macroImg'], null, [$me, 'macroAttrImg']);
	}

	/**
	 * @param MacroNode $node
	 * @param PhpWriter $writer
	 * @return string
	 */
	public function macroImg(MacroNode $node, PhpWriter $writer)
	{
		$arguments = self::prepareMacroArguments($node->args);

		$command = 'if(!file_exists($_imageProviderFile = "' . $arguments['namespace'] . '/' . $arguments['size'] . '_' . $arguments['flags'] . '/' . $arguments['name'] . '"))';
		$command .= '{ \CMS\Common\ImageProvider::generateImage("' . $arguments['name'] . '", "' . $arguments['namespace'] . '", "' . $arguments['size'] . '", "' . $arguments['flags'] . '", "' . $arguments['flags'] . '"); }';
		$command .= ' echo %escape($_imageProviderFile);';

		return $writer->write($writer->formatWord($command));
	}

	/**
	 * @param MacroNode $node
	 * @param PhpWriter $writer
	 * @return string
	 */
	public function macroAttrImg(MacroNode $node, PhpWriter $writer)
	{
		$arguments = self::prepareMacroArguments($node->args);

		$command = 'if(!file_exists($_imageProviderFile = "' . $arguments['namespace'] . '/' . $arguments['size'] . '_' . $arguments['flags'] . '/' . $arguments['name'] . '"))';
		$command .= '{ \CMS\Common\ImageProvider::generateImage("' . $arguments['name'] . '", "' . $arguments['namespace'] . '", "' . $arguments['size'] . '", "' . $arguments['flags'] . '", "' . $arguments['flags'] . '"); }';
		$command .= ' echo %escape($_imageProviderFile);';

		return $writer->write('?> src="<?php ' . $writer->formatWord($command) . '?>" <?php');
	}

	/**
	 * @param $macro
	 * @return array
	 */
	public static function prepareMacroArguments($macro)
	{
		$arguments = array_map(function ($value) {
			return trim($value);
		}, explode(',', $macro));

		$name = $arguments[0];
		$namespace = $arguments[1];
		$size = (isset($arguments[2]) AND !empty($arguments[2])) ? $arguments[2] : null;
		$flags = (isset($arguments[3]) AND !empty($arguments[3])) ? $arguments[3] : 'fit';

		return [
			'name'      => $name,
			'namespace' => $namespace,
			'size'      => $size,
			'flags'     => $flags
		];
	}

	/**
	 * @param $file
	 * @param $namespace
	 * @param $size
	 * @param $flag
	 * @return string|void
	 * @throws \Nette\Utils\UnknownImageFileException
	 */
	public static function generateImage($file, $namespace, $size, $flag)
	{
		if ( !$size )
			return $namespace . '/' . $file;

		$flagName = 'fit';

		if ( !$flag )
			$flag = Image::FIT;
		elseif ( !is_int($flag) ) {
			switch ( strtolower($flag) ) {
				case 'fit':
					$flag = Image::FIT;
					$flagName = 'fit';
					break;
				case 'fill':
					$flag = Image::FILL;
					$flagName = 'fill';
					break;
				case 'exact':
					$flag = Image::EXACT;
					$flagName = 'exact';
					break;
				case 'shrink_only':
					$flag = Image::SHRINK_ONLY;
					$flagName = 'shrink_only';
					break;
				case 'stretch':
					$flag = Image::STRETCH;
					$flagName = 'stretch';
					break;
				case 'blank':
					$flagName = 'blank';
					break;
			}
		}

		$originalFile = './' . $namespace . '/' . $file;

		if ( !file_exists($originalFile) )
			return;

		$thumbDir = './' . $namespace . '/' . $size . '_' . $flagName;

		if ( !file_exists($thumbDir) )
			@mkdir($thumbDir);

		if ( !file_exists($thumbDir . './' . $file) ) {

			list($width, $height) = explode('x', $size);


			$img = Image::fromFile($originalFile);
			ini_set('gd.jpeg_ignore_warning', 1);

			if ( $flagName == 'blank' ) {
				$blank = Image::fromBlank($width, $height, Image::rgb(255, 255, 255));
				$img->resize($width, $height);
				$blank->place($img, '50%', '50%');
				$blank->save($thumbDir . '/' . $file, 90);
			}
			else {
				$img->resize($width, $height, $flag);
				$img->save($thumbDir . '/' . $file, 90);
			}
		}
	}
}
