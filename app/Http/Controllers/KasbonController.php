<?php

namespace App\Http\Controllers;

use App\Models\Sale;
use App\Support\Format;
use App\Support\KasbonRecap;
use Illuminate\View\View;

class KasbonController extends Controller
{
    public function index(): View
    {
        $today = now()->startOfDay();

        $sales = Sale::query()
            ->active()
            ->whereNotNull('customer_id')
            ->with('customer')
            ->withSum('payments', 'amount')
            ->orderBy('due_date')
            ->orderBy('id')
            ->get()
            ->filter(fn (Sale $sale) => $sale->remaining() > 0);

        $groups = $sales
            ->groupBy('customer_id')
            ->map(function ($customerSales) use ($today) {
                $customer = $customerSales->first()->customer;
                $remaining = $customerSales->sum(fn (Sale $sale) => $sale->remaining());
                $due = $customerSales->pluck('due_date')->filter()->sort()->first();
                $number = Format::whatsappNumber($customer->phone);

                return [
                    'customer' => $customer,
                    'remaining' => $remaining,
                    'due' => $due,
                    'overdue' => $due !== null && $due->lt($today),
                    'sales' => $customerSales,
                    'whatsapp' => $number
                        ? 'https://wa.me/'.$number.'?text='.rawurlencode(KasbonRecap::reminder($customer->name, $remaining, $due))
                        : null,
                ];
            })
            ->sortBy([['overdue', 'desc'], ['remaining', 'desc']])
            ->values();

        $recap = KasbonRecap::text(
            $groups->map(fn ($group) => [
                'name' => $group['customer']->name,
                'remaining' => $group['remaining'],
                'due' => $group['due'],
            ])->all(),
            $today,
        );

        return view('admin.kasbon.index', [
            'groups' => $groups,
            'total' => $groups->sum('remaining'),
            'recap' => $recap,
            'today' => $today,
        ]);
    }
}
