<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Header pembelian / barang masuk dari supplier. */
class Purchase extends Model
{
    protected $fillable = [
        'reference_no',
        'supplier_id',
        'user_id',
        'purchase_date',
        'total',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'purchase_date' => 'date',
            'total' => 'integer',
        ];
    }

    /* ----------------------------- Relasi ----------------------------- */

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    /** Petugas yang mencatat pembelian. */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(PurchaseItem::class);
    }

    /* ------------------------------ Scope ----------------------------- */

    /** Pencarian berdasarkan nomor referensi atau nama supplier. */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        return $query->when(filled($term), function (Builder $q) use ($term) {
            $like = '%'.$term.'%';
            $q->where(function (Builder $w) use ($like) {
                $w->where('reference_no', 'like', $like)
                    ->orWhereHas('supplier', fn (Builder $s) => $s->where('name', 'like', $like));
            });
        });
    }

    /** Filter rentang tanggal pembelian (inklusif). Parameter boleh null. */
    public function scopeBetweenDates(Builder $query, ?CarbonInterface $from, ?CarbonInterface $to): Builder
    {
        return $query
            ->when($from, fn (Builder $q) => $q->where('purchase_date', '>=', $from->toDateString()))
            ->when($to, fn (Builder $q) => $q->where('purchase_date', '<=', $to->toDateString()));
    }
}
