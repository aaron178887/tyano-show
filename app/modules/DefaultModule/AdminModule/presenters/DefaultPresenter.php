<?php

namespace CMS\AdminModule\Presenters;

/**
 * Class DefaultPresenter
 * @package CMS\AdminModule\Presenters
 */
class DefaultPresenter extends SecuredPresenter
{

	public function actionDefault()
	{
		$this->template->xMiniWidgets = $this->getWidgets('miniWidgets');
		$this->template->miniWidgets = $this->getWidgets('smallWidgets');
		$this->template->widgets = $this->getWidgets('mediumWidgets');
	}

	/**
	 * @param $widgetsName
	 * @return array
	 * @throws \Exception
	 */
	protected function getWidgets($widgetsName)
	{
		$widgets = [];

		if ( isset($this->context->parameters[$widgetsName]) ) {

			$widgets = $this->context->parameters[$widgetsName];

			uasort($widgets, function ($a, $b) {
				return $a['order'] - $b['order'];
			});

			foreach ( $widgets as $name => $widget ) {
				$component = $this->context->getByType($widget['class'])->create();
				$this->addComponent($component, $name);
			}
		}

		return $widgets;
	}

}
