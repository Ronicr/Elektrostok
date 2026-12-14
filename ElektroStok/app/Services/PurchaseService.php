<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\StockMovement;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Proses bisnis: pembelian / barang masuk dari supplier.
 * Menambah stok (lewat StockService), mencatat kartu stok, dan memperbarui harga beli (HPP)
 * produk mengikuti harga pembelian terakhir.
 */
class PurchaseService
{
    public function __construct(private StockService $stock)
    {
    }

    /**
     * @param  array  $data  supplier_id, purchase_date (Y-m-d / Carbon), notes?,
     *                       items: [['product_id' => int, 'quantity' => int, 'purchase_price' => int], ...]
     */
    public function create(User $user, array $data): Purchase
    {
        $attempt = 0;

        while (true) {
            $attempt++;

            try {
                return DB::transaction(fn () => $this->persist($user, $data), 3);
            } catch (QueryException $e) {
                // Nomor referensi bentrok dengan transaksi lain -> ulangi dengan nomor baru
                if ($attempt >= 3 || ! str_contains($e->getMessage(), 'reference_no')) {
                    throw $e;
                }
            }
        }
    }

    private function persist(User $user, array $data): Purchase
    {
        $date = isset($data['purchase_date']) ? Carbon::parse($data['purchase_date'])->startOfDay() : today();

        // 1) Susun & validasi baris (produk yang sama tidak boleh dobel)
        $lines = [];
        foreach ($data['items'] ?? [] as $row) {
            $id = (int) ($row['product_id'] ?? 0);
            $qty = (int) ($row['quantity'] ?? 0);
            $price = (int) ($row['purchase_price'] ?? -1);

            if ($id < 1 || $qty < 1 || $price < 0) {
                throw new BusinessRuleException('Data barang pada pembelian tidak valid.');
            }

            if (isset($lines[$id])) {
                throw new BusinessRuleException('Produk yang sama tidak boleh muncul dua kali dalam satu pembelian.');
            }

            $lines[$id] = ['quantity' => $qty, 'price' => $price];
        }

        if ($lines === []) {
            throw new BusinessRuleException('Daftar barang pembelian masih kosong.');
        }

        ksort($lines); // urutan product_id tetap -> mencegah deadlock

        // 2) Kunci baris produk
        $products = Product::query()
            ->whereIn('id', array_keys($lines))
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        if ($products->count() !== count($lines)) {
            throw new BusinessRuleException('Ada produk pada pembelian yang tidak ditemukan di data produk.');
        }

        $total = 0;
        foreach ($lines as $line) {
            $total += $line['quantity'] * $line['price'];
        }

        // 3) Simpan header + rincian + tambah stok
        $purchase = Purchase::create([
            'reference_no' => $this->nextReferenceNumber($date),
            'supplier_id' => $data['supplier_id'],
            'user_id' => $user->id,
            'purchase_date' => $date->toDateString(),
            'total' => $total,
            'notes' => $data['notes'] ?? null,
        ]);

        foreach ($lines as $productId => $line) {
            $purchase->items()->create([
                'product_id' => $productId,
                'quantity' => $line['quantity'],
                'purchase_price' => $line['price'],
                'subtotal' => $line['quantity'] * $line['price'],
            ]);

            $this->stock->increase($productId, $line['quantity'], StockMovement::TYPE_PURCHASE, [
                'user_id' => $user->id,
                'reference_type' => 'purchase',
                'reference_id' => $purchase->id,
                'reference_no' => $purchase->reference_no,
                'moved_at' => $date->copy()->setTime(now()->hour, now()->minute, now()->second),
            ]);

            // Harga beli terbaru menjadi harga pokok (HPP) produk
            Product::query()->whereKey($productId)->update(['purchase_price' => $line['price']]);
        }

        return $purchase->load('items.product');
    }

    /** PO-YYYYMMDD-0001, urutan naik per hari. */
    private function nextReferenceNumber(CarbonInterface $date): string
    {
        $prefix = 'PO-'.$date->format('Ymd').'-';

        $last = Purchase::query()
            ->where('reference_no', 'like', $prefix.'%')
            ->orderByDesc('id')
            ->value('reference_no');

        $next = $last ? ((int) Str::afterLast($last, '-')) + 1 : 1;

        return $prefix.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }
}
