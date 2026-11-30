<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function index()
    {
        $products = Product::latest('id')->paginate(20);

        return view('admin.products.index', compact('products'));
    }

    public function create()
    {
        return view('admin.products.form', ['product' => new Product(['is_active' => true])]);
    }

    public function store(Request $request)
    {
        Product::create($this->validated($request));

        return redirect()->route('admin.products.index')->with('success', '商品已新增');
    }

    public function edit(Product $product)
    {
        return view('admin.products.form', compact('product'));
    }

    public function update(Request $request, Product $product)
    {
        $product->update($this->validated($request));

        return redirect()->route('admin.products.index')->with('success', '商品已更新');
    }

    public function destroy(Product $product)
    {
        $product->delete();

        return back()->with('success', '商品已刪除');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name'        => 'required|string|max:100',
            'description' => 'nullable|string|max:1000',
            'price'       => 'required|integer|min:1',
            'stock'       => 'required|integer|min:0',
        ]) + ['is_active' => $request->boolean('is_active')];
    }
}
