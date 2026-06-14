<?php

namespace CMS\Model;


/**
 * Class ProductCategoryManager
 * @package CMS\Model
 */
class ProductCategoryManager extends BaseManager
{

    /**
     * @var string
     */
    protected $tableName = 'product_category';

    public function getAutocompleteCategories($query)
    {
		$products = $this->findAll()
			->where('name LIKE ?', '%' . $query . '%');

		$response = [];
		$response['suggestions'] = [];

		foreach ( $products as $product ) {
			$response['suggestions'][$product->id]['value'] = $product->name;
			$response['suggestions'][$product->id]['id'] = $product->id;
		}

		return $response;
	}    
}
