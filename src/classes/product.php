<?php

namespace App\Classes;

class Product
{
    // Déclaration des propriétés de la classe
    public $id;
    public $name;
    public $description;
    public $price;
    public $image;
    public $category_id;
    public $stock_quantity;
    public $is_on_sale;
    public $sale_percentage;

    public function __construct(
        $id = null,
        $name = null,
        $description = null,
        $price = null,
        $image = null,
        $category_id = null,
        $stock_quantity = null,
        $is_on_sale = false,
        $sale_percentage = 0
    ) {
        $this->id = $id;
        $this->name = $name;
        $this->description = $description;
        $this->price = $price;
        $this->image = $image;
        $this->category_id = $category_id;
        $this->stock_quantity = $stock_quantity;
        $this->is_on_sale = $is_on_sale;
        $this->sale_percentage = $sale_percentage;
    }

    /**
     * Calcule le prix de vente après application d'une réduction.
     *
     * @return float
     */
    public function getSalePrice()
    {
        if ($this->is_on_sale && $this->sale_percentage > 0) {
            return $this->price * (1 - $this->sale_percentage / 100);
        }
        return $this->price;
    }
}