<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SalePayment;
use App\Services\SaleService;
use App\Support\Format;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SaleController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate(['tanggal' => ['nullable', 'date_format:Y-m-d']]);
        $date = Carbon::parse($validated['tanggal'] ?? now()->toDateString());

        $sales = Sale::query()
            ->with('customer')
            ->withSum('payments', 'amount')
            ->whereDate('sold_at', $date)
            ->orderByDesc('sold_at')
            ->orderByDesc('id')
            ->get();

        $turnover = (int) $sales->where('status', Sale::STATUS_ACTIVE)->sum('total');

        return view('admin.sales.index', compact('sales', 'date', 'turnover'));
    }

    public function create(Request $request): View
    {
        $products = Product::query()
            ->with('units')
            ->orderBy('name')
            ->get()
            ->map(fn (Product $product) => [
                'id' => $product->id,
                'label' => $product->name.' ('.$product->code.')',
                'track_stock' => $product->track_stock,
                'stock' => Format::quantity($product->stock),
                'base_unit' => $product->base_unit,
                'units' => $product->units->map(fn ($unit) => [
                    'id' => $unit->id,
                    'name' => $unit->name,
                    'price' => $unit->price,
                ])->values(),
            ])
            ->values();

        return view('admin.sales.create', [
            'products' => $products,
            'customers' => Customer::query()->orderBy('name')->get(['id', 'name', 'phone']),
            'canChangePrice' => Gate::allows('ubah-harga-nota'),
            'oldLines' => old('lines', []),
        ]);
    }

    public function store(Request $request, SaleService $service): RedirectResponse
    {
        $data = $request->validate([
            'lines' => ['required', 'array', 'min:1', 'max:100'],
            'lines.*.product_unit_id' => ['required', 'integer', 'exists:product_units,id'],
            'lines.*.quantity' => ['required', 'numeric', 'gt:0', 'max:1000000', 'decimal:0,3'],
            'lines.*.price' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'customer_id' => ['nullable', 'integer', 'exists:customers,id'],
            'new_customer_name' => ['nullable', 'string', 'max:255'],
            'new_customer_phone' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s()]+$/'],
            'delivery_fee' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'paid' => ['required', 'integer', 'min:0', 'max:'.SaleService::MAX_TOTAL],
            'payment_method' => ['nullable', Rule::in(SalePayment::METHODS)],
            'due_date' => ['nullable', 'date', 'after_or_equal:today'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $sale = $service->create($request->user(), $data);

        $redirect = redirect()->route('admin.sales.show', $sale)->with([
            'message' => 'Nota '.$sale->number.' tersimpan',
            'alert-type' => 'success',
        ]);

        $negative = Product::query()
            ->whereIn('id', $sale->items->pluck('product_id'))
            ->where('track_stock', true)
            ->where('stock', '<', 0)
            ->pluck('name');

        if ($negative->isNotEmpty()) {
            $redirect->with('stock_warning', 'Stok minus: '.$negative->implode(', ').'. Periksa jumlah barang di gudang dan koreksi stoknya.');
        }

        return $redirect;
    }

    public function cancel(Request $request, Sale $sale, SaleService $service): RedirectResponse
    {
        $data = $request->validate([
            'cancel_reason' => ['required', 'string', 'min:3', 'max:255'],
        ]);

        $service->cancel($sale, $request->user(), $data['cancel_reason']);

        return redirect()->route('admin.sales.show', $sale)->with([
            'message' => 'Nota '.$sale->number.' dibatalkan dan stok dikembalikan',
            'alert-type' => 'success',
        ]);
    }

    public function show(Sale $sale): View
    {
        $sale->load(['items', 'payments.user', 'customer', 'user', 'canceller']);

        return view('admin.sales.show', compact('sale'));
    }
}
