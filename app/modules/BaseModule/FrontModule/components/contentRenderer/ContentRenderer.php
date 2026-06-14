<?php


namespace CMS\FrontModule\Components;


use Nette\Application\UI\Control;

/**
 * Class ContentRenderer
 * @package CMS\FrontModule\Components
 */
class ContentRenderer extends Control
{

	/**
	 * @var \Nette\ComponentModel\IContainer
	 */
	protected $content;

	/**
	 * @var null
	 */
	protected $renderable;

	/**
	 * @var array
	 */
	protected $replace = [];

	/**
	 * ContentRenderer constructor.
	 * @param \Nette\ComponentModel\IContainer $content
	 * @param null $renderable
	 */
	public function __construct($content, $renderable)
	{
		parent::__construct();

		$this->content = $content;
		$this->renderable = $renderable;
	}

	/**
	 * @param $presenter
	 * @throws \Exception
	 */
	protected function attached($presenter)
	{
		parent::attached($presenter);

		foreach ( $this->renderable as $name => $namespace ) {
			preg_match_all("/\\[\\[\\[\\[\\[" . $name . ":[0-9]+\\]\\]\\]\\]\\]/", $this->content, $matches);
			foreach ( $matches[0] as $match ) {
				preg_match('/[0-9]+/', $match, $id);
				$id = $id[0];
				$componentName = $name . $id;
				if ( !isset($this[$componentName]) ) {
					$component = $this->presenter->context->getByType($namespace)->create($id);
					$this->addComponent($component, $componentName);
				}
				$this->replace[$match] = $componentName;
			}
		}
	}

	public function renderCSS()
	{
		$css = [];

		foreach ( $this->getComponents() as $component )
			$css[] = $component->getCSSTemplate();

		echo implode("\n", array_unique($css));
	}

	public function renderJS()
	{
		$js = [];

		foreach ( $this->getComponents() as $component )
			$js[] = $component->getJSTemplate();

		echo implode("\n", array_unique($js));
	}

	public function render()
	{
		foreach ( $this->replace as $match => $componentName )
			$this->content = str_replace($match, $this[$componentName]->getRenderTemplate(), $this->content);

		echo $this->content;
	}

}
