<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Satu baris kartu stok: setiap perubahan stok produk dicatat di sini. */
class StockMovement extends Model
{
    public const TYPE_OPENING = 'opening';
    public const TYPE_PURCHASE = 'purchase';
    public const TYPE_SALE = 'sale';
    public const TYPE_SALE_CANCEL = 'sale_cancel';
    public const TYPE_ADJUSTMENT = 'adjustment';

    /** Jenis pergerakan: kode => label. */
    public const TYPES = [
        self::TYPE_OPENING => 'Saldo Awal',
        self::TYPE_PURCHASE => 'Pembelian',
        self::TYPE_SALE => 'Penjualan',
        self::TYPE_SALE_CANCEL => 'Pembatalan Penjualan',
        self::TYPE_ADJUSTMENT => 'Penyesuaian Stok',
    ];

    protected $fillable = [
        'product_id',
        'user_id',
        'type',
        'quantity',
        'stock_before',
        'stock_after',
        'reference_type',
        'reference_id',
        'reference_no',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'stock_before' => 'integer',
            'stock_after' => 'integer',
            'reference_id' => 'integer',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /** Petugas yang melakukan perubahan (boleh kosong untuk data seeder). */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    protected function typeLabel(): Attribute
    {
        return Attribute::get(fn () => self::TYPES[$this->type] ?? ucfirst((string) $this->type));
    }

    protected function typeBadgeClass(): Attribute
    {
        return Attribute::get(fn () => match ($this->type) {
            self::TYPE_PURCHASE, self::TYPE_SALE_CANCEL => 'text-bg-success',
            self::TYPE_SALE => 'text-bg-primary',
            self::TYPE_ADJUSTMENT => 'text-bg-warning',
            default => 'text-bg-secondary',
        });
    }

    /** Tautan ke dokumen asal (struk penjualan / pembelian); null bila tidak ada. */
    protected function referenceUrl(): Attribute
    {
        return Attribute::get(function () {
            if (! $this->reference_id) {
                return null;
            }

            return match ($this->reference_type) {
                'sale' => route('sales.show', $this->reference_id),
                'purchase' => route('purchases.show', $this->reference_id),
                default => null,
            };
        });
    }
}
