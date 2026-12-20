<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductUnit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProductUnitController extends Controller
{
    public function create(Product $product): View
    {
        return view('admin.product_units.create', [
            'product' => $product,
            'unit' => new ProductUnit,
        ]);
    }

    public function store(Request $request, Product $product): RedirectResponse
    {
        $product->units()->create($request->validate($this->rules($product)));

        return redirect()->route('admin.products.edit', $product)->with([
            'message' => 'Satuan jual berhasil ditambahkan',
            'alert-type' => 'success',
        ]);
    }

    public function edit(Product $product, ProductUnit $unit): View
    {
        return view('admin.product_units.edit', compact('product', 'unit'));
    }

    public function update(Request $request, Product $product, ProductUnit $unit): RedirectResponse
    {
        $unit->update($request->validate($this->rules($product, $unit)));

        return redirect()->route('admin.products.edit', $product)->with([
            'message' => 'Satuan jual berhasil diperbarui',
            'alert-type' => 'success',
        ]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function rules(Product $product, ?ProductUnit $unit = null): array
    {
        return [
            'name' => [
                'required', 'string', 'max:50',
                Rule::unique('product_units', 'name')
                    ->where('product_id', $product->id)
                    ->ignore($unit),
            ],
            'qty_in_base' => ['required', 'numeric', 'gt:0', 'max:999999999', 'decimal:0,3'],
            'price' => ['required', 'integer', 'min:0', 'max:100000000'],
        ];
    }
}
