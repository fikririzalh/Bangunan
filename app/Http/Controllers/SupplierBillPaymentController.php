<?php

namespace App\Http\Controllers;

use App\Models\SalePayment;
use App\Models\SupplierBill;
use App\Services\SupplierBillService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SupplierBillPaymentController extends Controller
{
    public function store(Request $request, SupplierBill $supplierBill, SupplierBillService $service): RedirectResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'integer', 'min:1', 'max:'.SupplierBillService::MAX_AMOUNT],
            'method' => ['required', Rule::in(SalePayment::METHODS)],
        ]);

        $service->addPayment($supplierBill, $request->user(), (int) $data['amount'], $data['method']);

        return redirect()->route('admin.supplier-bills.show', $supplierBill)->with([
            'message' => 'Pembayaran ke supplier tercatat',
            'alert-type' => 'success',
        ]);
    }
}
