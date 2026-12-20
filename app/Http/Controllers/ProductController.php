<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q'));

        $products = Product::query()
            ->with('units')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', '%'.$search.'%')
                        ->orWhere('code', 'like', '%'.$search.'%');
                });
            })
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('admin.products.index', compact('products', 'search'));
    }

    public function create(): View
    {
        return view('admin.products.create', [
            'product' => new Product(['track_stock' => true]),
            'categories' => $this->categories(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate($this->rules() + [
            'unit_name' => ['required', 'string', 'max:50'],
            'unit_qty_in_base' => ['required', 'numeric', 'gt:0', 'max:999999999', 'decimal:0,3'],
            'unit_price' => ['required', 'integer', 'min:0', 'max:100000000'],
        ]);

        DB::transaction(function () use ($data, $request) {
            $product = Product::create($this->productData($data, $request));

            $product->units()->create([
                'name' => $data['unit_name'],
                'qty_in_base' => $data['unit_qty_in_base'],
                'price' => $data['unit_price'],
            ]);
        });

        return redirect()->route('admin.products.index')->with([
            'message' => 'Barang berhasil ditambahkan',
            'alert-type' => 'success',
        ]);
    }

    public function edit(Product $product): View
    {
        $product->load('units');

        return view('admin.products.edit', [
            'product' => $product,
            'categories' => $this->categories(),
        ]);
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $data = $request->validate($this->rules($product));

        $product->update($this->productData($data, $request));

        return redirect()->route('admin.products.edit', $product)->with([
            'message' => 'Data barang berhasil diperbarui',
            'alert-type' => 'success',
        ]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function rules(?Product $product = null): array
    {
        return [
            'code' => ['required', 'string', 'max:50', Rule::unique('products', 'code')->ignore($product)],
            'name' => ['required', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:100'],
            'base_unit' => ['required', 'string', 'max:20'],
            'stock' => ['nullable', 'numeric', 'min:0', 'max:999999999', 'decimal:0,3'],
            'track_stock' => ['boolean'],
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function productData(array $data, Request $request): array
    {
        return [
            'code' => $data['code'],
            'name' => $data['name'],
            'category' => $data['category'] ?? null,
            'base_unit' => $data['base_unit'],
            'stock' => $data['stock'] ?? 0,
            'track_stock' => $request->boolean('track_stock'),
        ];
    }

    /**
     * Kategori yang sudah dipakai, untuk saran isian.
     *
     * @return Collection<int, string>
     */
    private function categories(): Collection
    {
        return Product::query()
            ->whereNotNull('category')
            ->distinct()
            ->orderBy('category')
            ->pluck('category');
    }
}
