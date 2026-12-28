<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Sale;
use App\Models\SupplierBill;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $today = now()->startOfDay();

        $todaySales = Sale::query()
            ->active()
            ->whereBetween('sold_at', [$today, $today->copy()->endOfDay()]);

        $kasbon = Sale::query()
            ->active()
            ->whereNotNull('customer_id')
            ->withSum('payments', 'amount')
            ->get()
            ->filter(fn (Sale $sale) => $sale->remaining() > 0);

        $supplierBills = SupplierBill::query()
            ->active()
            ->withSum('payments', 'amount')
            ->get()
            ->filter(fn (SupplierBill $bill) => $bill->remaining() > 0);

        $tracked = Product::query()->where('track_stock', true);

        return view('admin.index', [
            'turnover' => (int) (clone $todaySales)->sum('total'),
            'saleCount' => (clone $todaySales)->count(),
            'kasbonTotal' => $kasbon->sum(fn (Sale $sale) => $sale->remaining()),
            'kasbonCustomers' => $kasbon->pluck('customer_id')->unique()->count(),
            'kasbonOverdue' => $kasbon
                ->filter(fn (Sale $sale) => $sale->due_date !== null && $sale->due_date->lt($today))
                ->pluck('customer_id')->unique()->count(),
            'supplierTotal' => $supplierBills->sum(fn (SupplierBill $bill) => $bill->remaining()),
            'supplierOverdue' => $supplierBills->filter(fn (SupplierBill $bill) => $bill->isOverdue($today))->count(),
            'stockNegative' => (clone $tracked)->where('stock', '<', 0)->count(),
            'stockEmpty' => (clone $tracked)->where('stock', 0)->count(),
        ]);
    }
}
