<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Exceptions\InsufficientStockException;
use App\Models\Product;
use App\Models\StockMovement;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * SATU-SATUNYA pintu untuk mengubah stok produk.
 *
 * Setiap perubahan:
 *  1. berjalan di dalam transaksi database (DB::transaction),
 *  2. mengunci baris produk (lockForUpdate) agar dua kasir tidak menjual stok yang sama bersamaan,
 *  3. menolak stok negatif (InsufficientStockException),
 *  4. dicatat di kartu stok (tabel stock_movements) lengkap dengan stok sebelum & sesudah.
 *
 * $context (semua opsional): user_id, reference_type, reference_id, reference_no, notes, moved_at.
 */
class StockService
{
    /** Tambah stok (pembelian, pembatalan penjualan). */
    public function increase(int $productId, int $quantity, string $type, array $context = []): StockMovement
    {
        return $this->move($productId, abs($quantity), $type, $context);
    }

    /** Kurangi stok (penjualan). Melempar InsufficientStockException bila stok kurang. */
    public function decrease(int $productId, int $quantity, string $type, array $context = []): StockMovement
    {
        return $this->move($productId, -abs($quantity), $type, $context);
    }

    /** Penyesuaian stok (stok opname): samakan stok sistem dengan hasil hitung fisik. */
    public function adjustTo(int $productId, int $newStock, ?int $userId = null, ?string $notes = null): StockMovement
    {
        if ($newStock < 0) {
            throw new BusinessRuleException('Stok fisik tidak boleh negatif.');
        }

        return DB::transaction(function () use ($productId, $newStock, $userId, $notes) {
            $product = Product::query()->lockForUpdate()->findOrFail($productId);

            $before = (int) $product->stock;
            $delta = $newStock - $before;

            if ($delta === 0) {
                throw new BusinessRuleException('Stok fisik sama dengan stok di sistem, tidak ada yang perlu disesuaikan.');
            }

            $product->stock = $newStock;
            $product->save();

            return $this->writeMovement($product, StockMovement::TYPE_ADJUSTMENT, $delta, $before, $newStock, [
                'user_id' => $userId,
                'notes' => $notes,
            ]);
        });
    }

    /**
     * Catat saldo awal stok sebuah produk (TIDAK mengubah stok produk).
     * Dipakai saat produk baru dibuat dengan stok awal, dan oleh StockOpeningSeeder.
     */
    public function recordOpening(Product $product, ?int $userId = null, ?CarbonInterface $when = null): StockMovement
    {
        $stock = (int) $product->stock;

        return $this->writeMovement($product, StockMovement::TYPE_OPENING, $stock, 0, $stock, [
            'user_id' => $userId,
            'notes' => 'Saldo awal stok',
            'moved_at' => $when,
        ]);
    }

    /** Inti perubahan stok. $delta positif = masuk, negatif = keluar. */
    private function move(int $productId, int $delta, string $type, array $context): StockMovement
    {
        if ($delta === 0) {
            throw new BusinessRuleException('Jumlah perubahan stok tidak boleh nol.');
        }

        return DB::transaction(function () use ($productId, $delta, $type, $context) {
            // FOR UPDATE: transaksi lain yang menyentuh produk ini menunggu sampai transaksi ini selesai
            $product = Product::query()->lockForUpdate()->findOrFail($productId);

            $before = (int) $product->stock;
            $after = $before + $delta;

            if ($after < 0) {
                throw new InsufficientStockException($product->name, $before, abs($delta));
            }

            $product->stock = $after;
            $product->save();

            return $this->writeMovement($product, $type, $delta, $before, $after, $context);
        });
    }

    private function writeMovement(Product $product, string $type, int $delta, int $before, int $after, array $context): StockMovement
    {
        $movement = new StockMovement([
            'product_id' => $product->id,
            'user_id' => $context['user_id'] ?? null,
            'type' => $type,
            'quantity' => $delta,
            'stock_before' => $before,
            'stock_after' => $after,
            'reference_type' => $context['reference_type'] ?? null,
            'reference_id' => $context['reference_id'] ?? null,
            'reference_no' => $context['reference_no'] ?? null,
            'notes' => $context['notes'] ?? null,
        ]);

        // Tanggal kejadian boleh ditentukan (dipakai seeder data historis); default = sekarang
        if (! empty($context['moved_at'])) {
            $movement->created_at = $context['moved_at'];
            $movement->updated_at = $context['moved_at'];
        }

        $movement->save();

        return $movement;
    }
}
