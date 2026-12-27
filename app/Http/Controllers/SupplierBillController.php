<?php

namespace App\Http\Controllers;

use App\Models\Supplier;
use App\Models\SupplierBill;
use App\Services\SupplierBillService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SupplierBillController extends Controller
{
    public const VIEWS = ['belum', 'lunas', 'batal'];

    public function index(Request $request): View
    {
        $show = in_array($request->query('tampil'), self::VIEWS, true) ? $request->query('tampil') : 'belum';
        $today = now()->startOfDay();

        $bills = SupplierBill::query()
            ->with('supplier')
            ->withSum('payments', 'amount')
            ->when($show === 'batal', fn ($query) => $query->where('status', SupplierBill::STATUS_CANCELLED))
            ->when($show !== 'batal', fn ($query) => $query->active())
            ->orderBy('due_date')
            ->orderBy('id')
            ->get();

        if ($show === 'belum') {
            $bills = $bills->filter(fn (SupplierBill $bill) => $bill->remaining() > 0);
        } elseif ($show === 'lunas') {
            $bills = $bills->filter(fn (SupplierBill $bill) => $bill->remaining() === 0)->sortByDesc('id')->values();
        } else {
            $bills = $bills->sortByDesc('id')->values();
        }

        $groups = $bills
            ->groupBy(fn (SupplierBill $bill) => $bill->supplier_id ?? 0)
            ->map(function ($supplierBills) use ($today) {
                $due = $supplierBills->pluck('due_date')->filter()->sort()->first();

                return [
                    'supplier' => $supplierBills->first()->supplier,
                    'remaining' => $supplierBills->sum(fn (SupplierBill $bill) => $bill->remaining()),
                    'due' => $due,
                    'overdue' => $supplierBills->contains(fn (SupplierBill $bill) => $bill->isOverdue($today)),
                    'bills' => $supplierBills,
                ];
            })
            ->sortBy([['overdue', 'desc'], ['remaining', 'desc']])
            ->values();

        return view('admin.supplier-bills.index', [
            'show' => $show,
            'groups' => $groups,
            'bills' => $bills,
            'total' => $groups->sum('remaining'),
            'today' => $today,
        ]);
    }

    public function create(): View
    {
        return view('admin.supplier-bills.create', [
            'suppliers' => Supplier::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request, SupplierBillService $service): RedirectResponse
    {
        $data = $request->validate([
            'supplier_id' => ['nullable', 'integer', 'exists:suppliers,id'],
            'new_supplier_name' => ['nullable', 'string', 'max:255'],
            'new_supplier_phone' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s()]+$/'],
            'bill_date' => ['required', 'date', 'before_or_equal:today'],
            'amount' => ['required', 'integer', 'min:1', 'max:'.SupplierBillService::MAX_AMOUNT],
            'due_date' => ['nullable', 'date', 'after_or_equal:bill_date'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $bill = $service->create($request->user(), $data);

        return redirect()->route('admin.supplier-bills.show', $bill)->with([
            'message' => 'Bon supplier tercatat',
            'alert-type' => 'success',
        ]);
    }

    public function show(SupplierBill $supplierBill): View
    {
        $supplierBill->load(['supplier', 'user', 'canceller', 'payments.user']);

        return view('admin.supplier-bills.show', ['bill' => $supplierBill]);
    }

    public function cancel(Request $request, SupplierBill $supplierBill, SupplierBillService $service): RedirectResponse
    {
        $data = $request->validate([
            'cancel_reason' => ['required', 'string', 'min:3', 'max:255'],
        ]);

        $service->cancel($supplierBill, $request->user(), $data['cancel_reason']);

        return redirect()->route('admin.supplier-bills.show', $supplierBill)->with([
            'message' => 'Bon dibatalkan',
            'alert-type' => 'success',
        ]);
    }
}
