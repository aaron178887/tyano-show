<?php

namespace CMS\FrontModule\Components;

/**
 * Class BaseControlTrait
 * @package CMS\FrontModule\Components
 */
trait BaseControlTrait
{

	/**
	 * @param null $suffix
	 * @param bool $useNotFoundTemplate
	 * @return bool|string
	 */
	protected function getTemplateFilePath($suffix = null, $useNotFoundTemplate = true)
	{
		$componentName = lcfirst($this->getReflection()->getShortName());
		$fileName = $componentName . $suffix . '.latte';

		$template = $this->presenter->context->parameters['template']['path'];
		if ( file_exists($path = $template . '/components/' . $componentName . '/' . $fileName) )
			return $path;
		elseif ( file_exists($path = dirname($this->getReflection()->getFileName()) . '/' . $fileName) )
			return $path;
		else {
			if ( $useNotFoundTemplate )
				return $this->presenter->context->parameters['COMMON_DIR'] . '/templateNotFound.latte';

			return false;
		}
	}

	/**
	 * @return null
	 */
	public function getCSSTemplate()
	{
		$templateFile = $this->getTemplateFilePath('CSS', false);

		if ( !$templateFile )
			return null;

		$this->template->setFile($templateFile);

		return $this->template;
	}

	/**
	 * @return null
	 */
	public function getJSTemplate()
	{
		$templateFile = $this->getTemplateFilePath('JS', false);

		if ( !$templateFile )
			return null;

		$this->template->setFile($templateFile);

		return $this->template;
	}

	public function renderCSS()
	{
		$template = $this->getCSSTemplate();

		if ( !$template )
			return;

		$template->render();
	}

	public function renderJS()
	{
		$template = $this->getJSTemplate();

		if ( !$template )
			return;

		$template->render();
	}

	protected function beforeRender()
	{
		// implemented by descendant class
	}

	/**
	 * @return mixed
	 */
	public function getRenderTemplate()
	{
		$this->beforeRender();
		$this->template->setFile($this->getTemplateFilePath());

		return $this->template;
	}

	public function render()
	{
		$this->beforeRender();
		$this->template->setFile($this->getTemplateFilePath());
		$this->template->render();
	}
}
