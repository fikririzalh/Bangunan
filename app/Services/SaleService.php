<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Product;
use App\Models\ProductUnit;
use App\Models\Sale;
use App\Models\SalePayment;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class SaleService
{
    /**
     * Batas total satu nota, jauh di bawah batas angka database.
     */
    public const MAX_TOTAL = 2000000000;

    /**
     * Membuat nota beserta barang, pembayaran, dan pengurangan stok dalam satu transaksi database.
     * Semua angka dihitung ulang di sini; angka total dari layar tidak dipakai.
     *
     * @param  array<string, mixed>  $data  isian yang sudah lolos validasi
     */
    public function create(User $user, array $data): Sale
    {
        // Nomor nota bisa bentrok kalau dua kasir menyimpan di detik yang sama. Coba lagi beberapa kali.
        for ($try = 1; $try <= 3; $try++) {
            try {
                return DB::transaction(fn () => $this->createOnce($user, $data));
            } catch (UniqueConstraintViolationException $e) {
                if ($try === 3) {
                    throw $e;
                }
            }
        }

        throw new \LogicException('tidak tercapai');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function createOnce(User $user, array $data): Sale
    {
        $canChangePrice = Gate::forUser($user)->allows('ubah-harga-nota');

        $units = ProductUnit::query()
            ->with('product')
            ->whereIn('id', collect($data['lines'])->pluck('product_unit_id'))
            ->get()
            ->keyBy('id');

        $items = [];
        $subtotal = 0;
        $baseUsed = [];

        foreach (array_values($data['lines']) as $index => $line) {
            $unit = $units[(int) $line['product_unit_id']];

            $price = ($canChangePrice && isset($line['price'])) ? (int) $line['price'] : $unit->price;
            $quantityMilli = self::toMilli($line['quantity']);
            $lineTotal = intdiv($price * $quantityMilli + 500, 1000);
            $baseMilli = intdiv($quantityMilli * self::toMilli($unit->qty_in_base) + 500, 1000);

            $items[] = [
                'product_id' => $unit->product_id,
                'product_unit_id' => $unit->id,
                'product_name' => $unit->product->name,
                'unit_name' => $unit->name,
                'quantity' => self::fromMilli($quantityMilli),
                'unit_price' => $price,
                'base_quantity' => self::fromMilli($baseMilli),
                'line_total' => $lineTotal,
                'stock_deducted' => (bool) $unit->product->track_stock,
            ];

            $subtotal += $lineTotal;

            if ($unit->product->track_stock) {
                $baseUsed[$unit->product_id] = ($baseUsed[$unit->product_id] ?? 0) + $baseMilli;
            }
        }

        $deliveryFee = (int) ($data['delivery_fee'] ?? 0);
        $total = $subtotal + $deliveryFee;

        if ($total < 1) {
            throw ValidationException::withMessages(['lines' => 'Total nota harus lebih dari nol.']);
        }
        if ($total > self::MAX_TOTAL) {
            throw ValidationException::withMessages(['lines' => 'Total nota terlalu besar. Periksa jumlah dan harganya.']);
        }

        $paid = (int) $data['paid'];

        if ($paid > $total) {
            throw ValidationException::withMessages(['paid' => 'Pembayaran tidak boleh lebih besar dari total nota.']);
        }

        $customerId = $data['customer_id'] ?? null;

        if (! $customerId && ! empty($data['new_customer_name'])) {
            $customerId = Customer::create([
                'name' => $data['new_customer_name'],
                'phone' => $data['new_customer_phone'] ?? null,
            ])->id;
        }

        $isKasbon = $paid < $total;

        if ($isKasbon && ! $customerId) {
            throw ValidationException::withMessages([
                'customer_id' => 'Pembayaran kurang dari total, jadi nama pelanggan wajib diisi untuk kasbon.',
            ]);
        }

        $soldAt = now();

        $sale = Sale::create([
            'number' => $this->nextNumber($soldAt),
            'customer_id' => $customerId,
            'user_id' => $user->id,
            'sold_at' => $soldAt,
            'delivery_fee' => $deliveryFee,
            'total' => $total,
            'due_date' => $isKasbon ? ($data['due_date'] ?? $soldAt->copy()->addDays(7)->toDateString()) : null,
            'status' => Sale::STATUS_ACTIVE,
            'notes' => $data['notes'] ?? null,
        ]);

        foreach ($items as $item) {
            $sale->items()->create($item);
        }

        if ($paid > 0) {
            $sale->payments()->create([
                'user_id' => $user->id,
                'amount' => $paid,
                'method' => $data['payment_method'] ?? 'tunai',
                'paid_at' => $soldAt,
            ]);
        }

        // Stok berkurang dalam satuan dasar. Boleh menjadi minus: pembeli sedang menunggu,
        // dan catatan stok bisa saja belum cocok dengan isi gudang.
        foreach ($baseUsed as $productId => $baseMilli) {
            Product::whereKey($productId)->decrement('stock', self::fromMilli($baseMilli));
        }

        return $sale;
    }

    /**
     * Membatalkan nota: nota tetap ada dengan tanda batal, dan stok kembali.
     * Hanya baris yang dulu memotong stok yang mengembalikannya.
     */
    public function cancel(Sale $sale, User $by, string $reason): void
    {
        DB::transaction(function () use ($sale, $by, $reason) {
            // Kunci baris nota supaya dua tekanan tombol bersamaan tidak mengembalikan stok dua kali.
            $locked = Sale::query()->whereKey($sale->id)->lockForUpdate()->firstOrFail();

            if ($locked->isCancelled()) {
                throw ValidationException::withMessages(['sale' => 'Nota ini sudah dibatalkan sebelumnya.']);
            }

            foreach ($locked->items as $item) {
                if ($item->stock_deducted) {
                    Product::whereKey($item->product_id)->increment('stock', $item->base_quantity);
                }
            }

            $locked->forceFill([
                'status' => Sale::STATUS_CANCELLED,
                'cancelled_at' => now(),
                'cancelled_by' => $by->id,
                'cancel_reason' => $reason,
            ])->save();
        });
    }

    /**
     * Mencatat pembayaran susulan untuk kasbon. Tidak boleh melebihi sisa.
     */
    public function addPayment(Sale $sale, User $by, int $amount, string $method): SalePayment
    {
        return DB::transaction(function () use ($sale, $by, $amount, $method) {
            $locked = Sale::query()->whereKey($sale->id)->lockForUpdate()->firstOrFail();

            if ($locked->isCancelled()) {
                throw ValidationException::withMessages(['amount' => 'Nota ini dibatalkan, tidak bisa menerima pembayaran.']);
            }

            $remaining = $locked->remaining();

            if ($remaining < 1) {
                throw ValidationException::withMessages(['amount' => 'Nota ini sudah lunas.']);
            }

            if ($amount > $remaining) {
                throw ValidationException::withMessages([
                    'amount' => 'Pembayaran melebihi sisa kasbon (Rp '.number_format($remaining, 0, ',', '.').').',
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

    private function nextNumber(Carbon $soldAt): string
    {
        $prefix = 'NT-'.$soldAt->format('ymd').'-';
        $sequence = Sale::query()->where('number', 'like', $prefix.'%')->count() + 1;

        return $prefix.str_pad((string) $sequence, 3, '0', STR_PAD_LEFT);
    }

    /**
     * Angka dengan tiga desimal menjadi bilangan bulat (perseribu), supaya hitungan tidak memakai pecahan.
     */
    public static function toMilli(string|int|float $value): int
    {
        return (int) round(((float) $value) * 1000);
    }

    public static function fromMilli(int $milli): string
    {
        return number_format($milli / 1000, 3, '.', '');
    }
}
