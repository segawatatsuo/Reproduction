<?php

namespace App\Http\Controllers;

use App\Models\ProductJa;
use App\Models\TopPage;
use App\Models\Category;
use Illuminate\Support\Facades\Auth;
use App\Services\ProductJaService;

class ProductJaController extends Controller
{
    protected $service;

    public function __construct(ProductJaService $service)
    {
        $this->service = $service;
    }

    public function index($category)
    {
        $user = Auth::user();

        session()->put('category', $category);

        $category_id = Category::where('category', $category)->value('id');

        $topPageItem = TopPage::where('category', $category_id)->first();

        $productsByMajor = $this->service->getProductsByCategoryGrouped($category, $user);

        return view('products.index', [
            'category' => $category,
            'productsByMajor' => $productsByMajor,
            'topPageItem' => $topPageItem,
        ]);
    }

    public function show($brand, $id)
    {
        $user = Auth::user();

        $data = $this->service->getProductDetail($brand, $id);

        return view('products.show', [
            'product' => $data['product'],
            'subImages' => $data['subImages'],
            'user' => $user,
        ]);
    }

}
