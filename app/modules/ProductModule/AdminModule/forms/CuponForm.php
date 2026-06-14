<?php


namespace CMS\AdminModule\Forms;


use CMS\Model\LocaleManager;
use Nette\Forms\IControl;
use Nifty\Form\TranslatedForm as Form;

/**
 * Class CuponForm
 * @package CMS\AdminModule\Forms
 */
class CuponForm extends Form
{

    /**
	 * CuponForm constructor.
	 * @param LocaleManager $locales
	 */
    public function __construct(LocaleManager $locales)
    {
        parent::__construct($locales);
        
        $this->addText('code', 'Kód:')
            ->addRule(FORM::FILLED, 'Zadejte kód kupónu.');
        
        $this->addText('value', 'Hodnota slevy:')
            ->addRule(FORM::FILLED, 'Zadejte hodnotu slevy.');
        
        $this->addText('from', 'Datum platnosti od:')
            ->addCondition(Form::FILLED)
                ->addRule([$this, 'validateDatetime'], 'Zadejte validní datum a čas publikování.');

        $this->addText('to', 'Datum platnosti do:')
            ->addCondition(Form::FILLED)
                ->addRule([$this, 'validateDatetime'], 'Zadejte validní datum a čas publikování.');

        $this->addText('product_id', 'Produkty:');
        $this->addText('category_id', 'Kategorie:');
            
        $this->addSubmit('send', 'Uložit');
    }
    
	/**
	 * @param IControl $control
	 * @return bool
	 */
	public static function validateDatetime(IControl $control)
	{
		$value = $control->getValue();

		$exploded = explode(' ', $value);
		if(count($exploded) != 2)
			return false;

		$date = explode('.', $exploded[0]);

		if(count($date) != 3)
			return false;

		if(!checkdate($date[1], $date[0], $date[2]))
			return false;

		$time = explode(':', $exploded[1]);

		if(count($time) != 2)
			return false;

		return ($time[0] >= 0) && ($time[0] < 24) && ($time[1] >= 0) && ($time[1] < 60);
	}
}