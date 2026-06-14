<?php


namespace CMS\AdminModule\Presenters;

use CMS\AdminModule\Forms\CuponForm;
use CMS\AdminModule\Grids\CuponGrid;
use CMS\Model\CuponManager;
use CMS\Model\CuponProductManager;
use CMS\Model\LocaleManager;
use CMS\Model\ProductCategoryManager;
use CMS\Model\ProductManager;
use Nette\Application\Responses\JsonResponse;
use Nette\Application\UI\Form;

/**
 * Class CuponPresenter
 * @package CMS\AdminModule\Presenters
 */
class CuponPresenter extends SecuredPresenter
{
    /** @var LocaleManager @inject*/
    public $locales;
    
    /** @var ProductCategoryManager @inject*/
    public $categories;
    
    /** @var ProductManager @inject*/
    public $products;
    
    /** @var CuponManager @inject*/
    public $cupons;
    
    /** @var CuponProductManager @inject*/
    public $cuponProducts;
    
    /** @var  \CMS\AdminModule\Forms\ICuponFormFactory @inject */
    public $cuponFormFactory;

    public function actionDefault() {
    }

    public function actionNew() {
    }

    public function actionEdit($id) {
        $cupon = $this->cupons->findOneBy(['id' => $id]);
        $cuponArray = $cupon->toArray();

		$cuponArray = $cupon->toArray();
		$cuponArray['from'] = new \DateTime($cupon['from']);
		$cuponArray['from'] = $cuponArray['from']->format('j.n.Y G:i');
        
		$cuponArray['to'] = new \DateTime($cupon['to']);
		$cuponArray['to'] = $cuponArray['to']->format('j.n.Y G:i');
        
        $this['cuponForm']->setDefaults($cuponArray);
        $this->template->cupon = $cupon;
        $this->template->products = $this->cuponProducts->findAll()->where('cupon_id', $id)->where('product_id > ?', 0);
        $this->template->categories = $this->cuponProducts->findAll()->where('cupon_id', $id)->where('category_id > ?', 0);
    }

    public function createComponentCuponForm() : CuponForm {
        $form = $this->cuponFormFactory->create();

        if($this->action == 'new')
            $form->onSuccess[] = [$this, 'cuponFormSubmitted'];
        
        if($this->action == 'edit')
            $form->onSuccess[] = [$this, 'cuponEditFormSubmitted'];

        return $form;
    }

    public function cuponFormSubmitted(Form $form) {
        $values = $form->getValues();
        unset($values["product_id"]);
        unset($values["category_id"]);


        $values['from'] = \DateTime::createFromFormat('j.n.Y G:i', $values['from']);
        $values['to'] = \DateTime::createFromFormat('j.n.Y G:i', $values['to']);
        $this->cupons->createRow((array) $values);

        $this->flashMessage('Kupón byl úspéšně vytvořen.', 'success');
        $this->redirect('Cupon:');
    }
    
    public function cuponEditFormSubmitted(Form $form) {
        $values = $form->getValues();
        unset($values["product_id"]);
        unset($values["category_id"]);        

		$id = $this->getParameter('id');
		$values['id'] = $id;

        $values['from'] = \DateTime::createFromFormat('j.n.Y G:i', $values['from']);
        $values['to'] = \DateTime::createFromFormat('j.n.Y G:i', $values['to']);

        $cupon = $this->cupons->findOneBy(['id' => $id]);
        $cupon->update((array) $values);

        $this->flashMessage('Kupón byl úspéšně upraven.', 'success');
        $this->redirect('Cupon:');
    }
    
	/**
	 * @param null $query
	 */
	public function handleAutocomplete($query = null)
	{
		$this->sendResponse(new JsonResponse($this->products->getAutocompleteProducts($query)));
	}

    /**
     * @param null $query
     */
    public function handleAutocompleteCategory($query = null)
    {
        $this->sendResponse(new JsonResponse($this->categories->getAutocompleteCategories($query)));
    }

    public function createComponentCuponGrid() {
        return new CuponGrid($this->cupons);
    }

    public function createComponentCuponProductForm() : Form {
        $form = new Form();

		$form->addText('product_id')
        ->setRequired('Vyberte produkt.');

        $form->addSubmit('send', 'Přidat');

        $form->onSuccess[] = [$this, 'cuponProductFormSubmitted'];

        return $form;
    }

    public function cuponProductFormSubmitted(Form $form) {
        $values = $form->getValues();
        
        $cuponID = $this->getParameter('id');
        $productID = $values['product_id'];

        $cuponProduct = $this->cuponProducts->findAll()->where('product_id = ? AND cupon_id = ?', $productID, $cuponID);

        if ($cuponProduct->count()) {
            $form->addError('Tento produkt je již přiřazen k tomuto kopónu.');
            return;
        }

        $this->cuponProducts->createRow([
            'product_id' => $productID, 
            'cupon_id' => $cuponID
        ], false);

        $this->flashMessage('Ke kupónu byl úspěšně přidán produkt', 'success');
        $this->redirect("Cupon:edit", $cuponID);
    }    

    public function handleProductDelete($cuponID, $productID){
        $cuponProduct = $this->cuponProducts->findOneBy(['cupon_id' => $cuponID, 'product_id' => $productID]);

        $result = $cuponProduct->delete();
    }

    public function handleCategoryDelete($cuponID, $categoryID){
        $cuponProduct = $this->cuponProducts->findOneBy(['cupon_id' => $cuponID, 'category_id' => $categoryID]);

        $result = $cuponProduct->delete();
    }

    public function createComponentCuponCategoryForm() : Form {
        $form = new Form();

        $form->addText('category_id')
        ->setRequired('Vyberte kategorii.');

        $form->addSubmit('send', 'Přidat');

        $form->onSuccess[] = [$this, 'cuponCategoryFormSubmitted'];

        return $form;
    }

    public function cuponCategoryFormSubmitted(Form $form) {
        $values = $form->getValues();
        
        $cuponID = $this->getParameter('id');
        $categoryID = $values['category_id'];


        $cuponProduct = $this->cuponProducts->findAll()
            ->where('category_id = ? AND cupon_id = ?', $categoryID, $cuponID);

        if ($cuponProduct->count()) {
            $form->addError('Tato kategorie je již přiřazena k tomuto kopónu.');
            return;
        }

        $this->cuponProducts->createRow([
            'category_id' => $categoryID, 
            'cupon_id' => $cuponID
        ], false);

        $this->flashMessage('Ke kupónu byla úspěšně přidána kategorie', 'success');
        $this->redirect("Cupon:edit", $cuponID);
    }   
}