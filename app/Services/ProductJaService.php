<?php

namespace App\Services;

use App\Models\ProductJa;

class ProductJaService
{
    public function getProductsByCategoryGrouped($category, $user)
    {
        return ProductJa::with(['category', 'mainImage'])
            ->brandCategory($category)
            ->visible()
            ->forUser($user)
            ->get()
            ->groupBy('major_classification');
    }

    public function getProductDetail($category, $id)
    {
        $product = ProductJa::with(['category', 'mainImage'])
            ->brandCategory($category)
            ->where('id', $id)
            ->firstOrFail();

        $subImages = $product->subImages()
            ->where('is_main', 0)
            ->get();

        return compact('product', 'subImages');
    }
}
