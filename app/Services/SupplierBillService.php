<?php

namespace App\Services;

use App\Models\Supplier;
use App\Models\SupplierBill;
use App\Models\SupplierBillPayment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SupplierBillService
{
    /**
     * Batas nominal satu bon, sama dengan batas total nota penjualan.
     */
    public const MAX_AMOUNT = SaleService::MAX_TOTAL;

    /**
     * Mencatat bon dari supplier. Kalau supplier belum ada, bisa dibuat sekaligus dari namanya.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(User $by, array $data): SupplierBill
    {
        return DB::transaction(function () use ($by, $data) {
            $supplierId = $data['supplier_id'] ?? null;

            if (! $supplierId && ! empty($data['new_supplier_name'])) {
                $name = trim($data['new_supplier_name']);

                // Nama yang sudah ada (huruf besar atau kecil sama saja) dipakai lagi, supaya tidak ada supplier ganda.
                $supplierId = Supplier::whereRaw('lower(name) = ?', [mb_strtolower($name)])->value('id')
                    ?? Supplier::create(['name' => $name, 'phone' => $data['new_supplier_phone'] ?? null])->id;
            }

            return SupplierBill::create([
                'supplier_id' => $supplierId,
                'user_id' => $by->id,
                'bill_date' => $data['bill_date'],
                'amount' => (int) $data['amount'],
                'due_date' => $data['due_date'] ?? null,
                'notes' => $data['notes'] ?? null,
                'status' => SupplierBill::STATUS_ACTIVE,
            ]);
        });
    }

    /**
     * Mencatat pembayaran ke supplier. Tidak boleh melebihi sisa hutang bon.
     */
    public function addPayment(SupplierBill $bill, User $by, int $amount, string $method): SupplierBillPayment
    {
        return DB::transaction(function () use ($bill, $by, $amount, $method) {
            // Kunci baris bon supaya dua pembayaran bersamaan tidak sama-sama lolos pemeriksaan sisa.
            $locked = SupplierBill::query()->whereKey($bill->id)->lockForUpdate()->firstOrFail();

            if ($locked->isCancelled()) {
                throw ValidationException::withMessages(['amount' => 'Bon ini dibatalkan, tidak bisa menerima pembayaran.']);
            }

            $remaining = $locked->remaining();

            if ($remaining < 1) {
                throw ValidationException::withMessages(['amount' => 'Bon ini sudah lunas.']);
            }

            if ($amount > $remaining) {
                throw ValidationException::withMessages([
                    'amount' => 'Pembayaran melebihi sisa hutang (Rp '.number_format($remaining, 0, ',', '.').').',
                ]);
            }

            return $locked->payments()->create([
                'user_id' => $by->id,
                'amount' => $amount,
                'method' => $method,
                'paid_at' => now(),
            ]);
        });
    }

    /**
     * Membatalkan bon yang salah catat. Bon tetap tersimpan dengan tanda batal.
     */
    public function cancel(SupplierBill $bill, User $by, string $reason): void
    {
        DB::transaction(function () use ($bill, $by, $reason) {
            $locked = SupplierBill::query()->whereKey($bill->id)->lockForUpdate()->firstOrFail();

            if ($locked->isCancelled()) {
                throw ValidationException::withMessages(['bill' => 'Bon ini sudah dibatalkan sebelumnya.']);
            }

            $locked->forceFill([
                'status' => SupplierBill::STATUS_CANCELLED,
                'cancelled_at' => now(),
                'cancelled_by' => $by->id,
                'cancel_reason' => $reason,
            ])->save();
        });
    }
}
