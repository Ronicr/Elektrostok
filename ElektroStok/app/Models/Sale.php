<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Header transaksi penjualan (satu struk/invoice). */
class Sale extends Model
{
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_CANCELLED = 'cancelled';

    /** Metode pembayaran: kode => label yang ditampilkan. */
    public const PAYMENT_METHODS = [
        'tunai' => 'Tunai',
        'transfer' => 'Transfer Bank',
        'qris' => 'QRIS',
        'debit' => 'Kartu Debit',
    ];

    protected $fillable = [
        'invoice_no',
        'user_id',
        'customer_id',
        'sale_date',
        'subtotal',
        'discount',
        'total',
        'paid_amount',
        'change_amount',
        'payment_method',
        'status',
        'notes',
        'cancelled_at',
        'cancelled_by',
        'cancel_reason',
    ];

    protected function casts(): array
    {
        return [
            'sale_date' => 'datetime',
            'cancelled_at' => 'datetime',
            'subtotal' => 'integer',
            'discount' => 'integer',
            'total' => 'integer',
            'paid_amount' => 'integer',
            'change_amount' => 'integer',
        ];
    }

    /* ----------------------------- Relasi ----------------------------- */

    /** Kasir yang melayani transaksi. */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Pelanggan (boleh kosong = pembeli umum). */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /** Administrator yang membatalkan transaksi. */
    public function canceller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(SaleItem::class);
    }

    /* ------------------------------ Scope ----------------------------- */

    public function scopeCompleted(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_COMPLETED);
    }

    public function scopeCancelled(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_CANCELLED);
    }

    /** Pencarian berdasarkan nomor invoice atau nama pelanggan. */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        return $query->when(filled($term), function (Builder $q) use ($term) {
            $like = '%'.$term.'%';
            $q->where(function (Builder $w) use ($like) {
                $w->where('invoice_no', 'like', $like)
                    ->orWhereHas('customer', fn (Builder $c) => $c->where('name', 'like', $like));
            });
        });
    }

    /** Filter rentang tanggal (inklusif). Parameter boleh null. */
    public function scopeBetweenDates(Builder $query, ?CarbonInterface $from, ?CarbonInterface $to): Builder
    {
        return $query
            ->when($from, fn (Builder $q) => $q->where('sale_date', '>=', $from->copy()->startOfDay()))
            ->when($to, fn (Builder $q) => $q->where('sale_date', '<=', $to->copy()->endOfDay()));
    }

    /* ---------------------------- Accessor ---------------------------- */

    protected function statusLabel(): Attribute
    {
        return Attribute::get(fn () => $this->status === self::STATUS_CANCELLED ? 'Dibatalkan' : 'Selesai');
    }

    protected function statusBadgeClass(): Attribute
    {
        return Attribute::get(fn () => $this->status === self::STATUS_CANCELLED ? 'text-bg-danger' : 'text-bg-success');
    }

    protected function paymentLabel(): Attribute
    {
        return Attribute::get(fn () => self::PAYMENT_METHODS[$this->payment_method] ?? ucfirst((string) $this->payment_method));
    }

    public function isCancelled(): bool
    {
        return $this->status === self::STATUS_CANCELLED;
    }
}
