<?php

namespace App\Models;

use Database\Factories\SupplierBillFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class SupplierBill extends Model
{
    /** @use HasFactory<SupplierBillFactory> */
    use HasFactory;

    public const STATUS_ACTIVE = 'active';

    public const STATUS_CANCELLED = 'cancelled';

    // Kolom pembatalan sengaja tidak ada di sini: hanya SupplierBillService yang mengisinya (lewat forceFill).
    protected $fillable = [
        'supplier_id',
        'user_id',
        'bill_date',
        'amount',
        'due_date',
        'notes',
        'status',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'bill_date' => 'date',
            'due_date' => 'date',
            'cancelled_at' => 'datetime',
            'amount' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Supplier, $this>
     */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function canceller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    /**
     * @return HasMany<SupplierBillPayment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(SupplierBillPayment::class)->orderBy('id');
    }

    /**
     * @param  Builder<SupplierBill>  $query
     * @return Builder<SupplierBill>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_ACTIVE);
    }

    public function isCancelled(): bool
    {
        return $this->status === self::STATUS_CANCELLED;
    }

    /**
     * Jumlah yang sudah dibayarkan ke supplier. Memakai hasil withSum() kalau sudah dimuat.
     */
    public function paidAmount(): int
    {
        return (int) ($this->payments_sum_amount ?? $this->payments()->sum('amount'));
    }

    /**
     * Sisa hutang bon ini. Bon yang dibatalkan tidak lagi menjadi hutang.
     */
    public function remaining(): int
    {
        if ($this->isCancelled()) {
            return 0;
        }

        return max(0, $this->amount - $this->paidAmount());
    }

    /**
     * Lewat batas bayar? Hari jatuh tempo itu sendiri belum dianggap lewat.
     */
    public function isOverdue(?Carbon $today = null): bool
    {
        return $this->remaining() > 0
            && $this->due_date !== null
            && $this->due_date->lt(($today ?? now())->copy()->startOfDay());
    }
}
