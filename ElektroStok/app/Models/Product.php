<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    protected $fillable = [
        'category_id',
        'sku',
        'name',
        'brand',
        'description',
        'purchase_price',
        'selling_price',
        'stock',
        'min_stock',
        'warranty_months',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'purchase_price' => 'integer',
            'selling_price' => 'integer',
            'stock' => 'integer',
            'min_stock' => 'integer',
            'warranty_months' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /* ----------------------------- Relasi ----------------------------- */

    /** Setiap produk milik satu kategori. */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /** Kartu stok: riwayat semua perubahan stok produk ini. */
    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    /** Baris penjualan yang memuat produk ini. */
    public function saleItems(): HasMany
    {
        return $this->hasMany(SaleItem::class);
    }

    /* ------------------------------ Scope ----------------------------- */

    /** Pencarian berdasarkan nama, SKU, atau merek. */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        return $query->when(filled($term), function (Builder $q) use ($term) {
            $like = '%'.$term.'%';
            $q->where(function (Builder $w) use ($like) {
                $w->where('name', 'like', $like)
                    ->orWhere('sku', 'like', $like)
                    ->orWhere('brand', 'like', $like);
            });
        });
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /** Stok menipis: masih ada, tetapi sudah di bawah/sama dengan batas minimum. */
    public function scopeLowStock(Builder $query): Builder
    {
        return $query->where('stock', '>', 0)->whereColumn('stock', '<=', 'min_stock');
    }

    /** Perlu restok: stok sudah habis atau sudah menyentuh batas minimum. */
    public function scopeNeedsRestock(Builder $query): Builder
    {
        return $query->whereColumn('stock', '<=', 'min_stock');
    }

    public function scopeOutOfStock(Builder $query): Builder
    {
        return $query->where('stock', '<=', 0);
    }

    public function scopeSafeStock(Builder $query): Builder
    {
        return $query->whereColumn('stock', '>', 'min_stock');
    }

    /* ---------------------------- Accessor ---------------------------- */

    /** habis | menipis | aman */
    protected function stockStatus(): Attribute
    {
        return Attribute::get(function () {
            if ($this->stock <= 0) {
                return 'habis';
            }

            return $this->stock <= $this->min_stock ? 'menipis' : 'aman';
        });
    }

    protected function stockBadgeClass(): Attribute
    {
        return Attribute::get(fn () => match ($this->stock_status) {
            'habis' => 'text-bg-danger',
            'menipis' => 'text-bg-warning',
            default => 'text-bg-success',
        });
    }

    /** Keuntungan kotor per unit (harga jual - harga beli). */
    protected function margin(): Attribute
    {
        return Attribute::get(fn () => $this->selling_price - $this->purchase_price);
    }
}
