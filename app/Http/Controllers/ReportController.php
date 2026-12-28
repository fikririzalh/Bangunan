<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Sale;
use App\Models\SalePayment;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ReportController extends Controller
{
    /**
     * Rentang laporan omzet paling panjang, dalam hari.
     */
    public const MAX_DAYS = 366;

    public function sales(Request $request): View
    {
        $data = $request->validate([
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date'],
        ]);

        $to = isset($data['sampai']) ? Carbon::parse($data['sampai'])->startOfDay() : now()->startOfDay();
        $from = isset($data['dari']) ? Carbon::parse($data['dari'])->startOfDay() : $to->copy()->startOfMonth();

        if ($from->gt($to)) {
            if (isset($data['dari'], $data['sampai'])) {
                throw ValidationException::withMessages([
                    'sampai' => 'Tanggal akhir tidak boleh sebelum tanggal awal.',
                ]);
            }

            $to = $from->copy();
        }

        if ($from->copy()->addDays(self::MAX_DAYS - 1)->lt($to)) {
            throw ValidationException::withMessages([
                'sampai' => 'Rentang laporan paling lama '.self::MAX_DAYS.' hari.',
            ]);
        }

        $end = $to->copy()->endOfDay();

        $perDay = Sale::query()
            ->active()
            ->whereBetween('sold_at', [$from, $end])
            ->selectRaw('date(sold_at) as day, count(*) as notas, sum(total) as turnover')
            ->groupBy('day')
            ->get()
            ->keyBy('day');

        $received = SalePayment::query()
            ->join('sales', 'sales.id', '=', 'sale_payments.sale_id')
            ->where('sales.status', Sale::STATUS_ACTIVE)
            ->whereBetween('sale_payments.paid_at', [$from, $end])
            ->selectRaw('date(sale_payments.paid_at) as day, sale_payments.method as method, sum(sale_payments.amount) as amount')
            ->groupBy('day', 'method')
            ->get();

        $days = $perDay->keys()->merge($received->pluck('day'))->unique()->sortDesc()->values();

        $rows = $days->map(fn (string $day) => [
            'date' => Carbon::parse($day),
            'notas' => (int) ($perDay[$day]->notas ?? 0),
            'turnover' => (int) ($perDay[$day]->turnover ?? 0),
            'received' => (int) $received->where('day', $day)->sum('amount'),
        ]);

        return view('admin.reports.sales', [
            'from' => $from,
            'to' => $to,
            'rows' => $rows,
            'totalNotas' => $rows->sum('notas'),
            'totalTurnover' => $rows->sum('turnover'),
            'totalReceived' => $rows->sum('received'),
            'totalCash' => (int) $received->where('method', 'tunai')->sum('amount'),
            'totalTransfer' => (int) $received->where('method', 'transfer')->sum('amount'),
            'cancelled' => Sale::query()
                ->where('status', Sale::STATUS_CANCELLED)
                ->whereBetween('sold_at', [$from, $end])
                ->count(),
        ]);
    }

    public function stock(Request $request): View
    {
        $show = $request->query('tampil') === 'habis' ? 'habis' : 'semua';

        $products = Product::query()
            ->where('track_stock', true)
            ->when($show === 'habis', fn ($query) => $query->where('stock', '<=', 0)->orderBy('stock'))
            ->orderBy('name')
            ->paginate(50)
            ->withQueryString();

        return view('admin.reports.stock', [
            'show' => $show,
            'products' => $products,
            'trackedCount' => Product::where('track_stock', true)->count(),
            'emptyCount' => Product::where('track_stock', true)->where('stock', 0)->count(),
            'negativeCount' => Product::where('track_stock', true)->where('stock', '<', 0)->count(),
            'untrackedCount' => Product::where('track_stock', false)->count(),
        ]);
    }
}
