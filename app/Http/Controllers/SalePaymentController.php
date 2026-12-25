<?php

namespace App\Http\Controllers;

use App\Models\Sale;
use App\Models\SalePayment;
use App\Services\SaleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SalePaymentController extends Controller
{
    public function store(Request $request, Sale $sale, SaleService $service): RedirectResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'integer', 'min:1', 'max:'.SaleService::MAX_TOTAL],
            'method' => ['required', Rule::in(SalePayment::METHODS)],
        ]);

        $service->addPayment($sale, $request->user(), (int) $data['amount'], $data['method']);

        return redirect()->route('admin.sales.show', $sale)->with([
            'message' => 'Pembayaran tercatat',
            'alert-type' => 'success',
        ]);
    }
}
