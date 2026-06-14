<?php

namespace CMS\Model;


use Nette\Neon\Decoder;
use Nette\Neon\Encoder;

/**
 * Class NeonManager
 * @package CMS\Model
 */
class NeonManager
{

	/** @var Decoder|null */
	protected $decoder = null;

	/** @var Encoder|null  */
	protected $encoder = null;

	/**
	 * @param $var
	 * @param int $options
	 * @return string
	 */
	public function encode($var, $options = Encoder::BLOCK)
	{
		if ( !$this->encoder )
			$this->encoder = new Encoder();

		return $this->encoder->encode($var, $options);
	}

	/**
	 * @param $neonPath
	 * @return mixed
	 */
	public function decodeFile($neonPath)
	{
		if ( !$this->decoder )
			$this->decoder = new Decoder();

		return $this->decoder->decode(file_get_contents('nette.safe://' . $neonPath));
	}
}
