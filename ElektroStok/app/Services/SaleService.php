<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Exceptions\InsufficientStockException;
use App\Models\Product;
use App\Models\Sale;
use App\Models\StockMovement;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Proses bisnis utama: transaksi penjualan.
 *
 * Aturan penting (semua dijaga DI SINI, bukan di browser):
 *  - harga jual & HPP dibaca dari database, bukan dari input pengguna;
 *  - hanya produk aktif yang boleh dijual, stok tidak boleh minus;
 *  - diskon tidak boleh melebihi subtotal; pembayaran tunai harus >= total;
 *  - semua langkah (header, rincian, pengurangan stok, kartu stok) satu transaksi: gagal satu = batal semua.
 */
class SaleService
{
    public function __construct(private StockService $stock)
    {
    }

    /**
     * Simpan penjualan baru.
     *
     * @param  array  $data  customer_id?, payment_method, discount?, paid_amount?, notes?, sale_date? (Carbon),
     *                       items: [['product_id' => int, 'quantity' => int], ...]
     */
    public function create(User $cashier, array $data): Sale
    {
        $attempt = 0;

        while (true) {
            $attempt++;

            try {
                return DB::transaction(fn () => $this->persist($cashier, $data), 3);
            } catch (QueryException $e) {
                // Nomor invoice bentrok dengan transaksi lain yang tersimpan di detik yang sama:
                // ulangi (nomor baru dihitung ulang). Selain itu, lempar kembali.
                if ($attempt >= 3 || ! str_contains($e->getMessage(), 'invoice_no')) {
                    throw $e;
                }
            }
        }
    }

    /** Batalkan penjualan: stok dikembalikan dan tercatat di kartu stok. Hanya boleh sekali. */
    public function cancel(Sale $sale, User $admin, string $reason): Sale
    {
        return DB::transaction(function () use ($sale, $admin, $reason) {
            $locked = Sale::query()->lockForUpdate()->findOrFail($sale->id);

            if ($locked->status === Sale::STATUS_CANCELLED) {
                throw new BusinessRuleException('Penjualan ini sudah dibatalkan sebelumnya.');
            }

            // Urutan product_id tetap -> mencegah deadlock antar transaksi
            $items = $locked->items()->orderBy('product_id')->get();

            foreach ($items as $item) {
                $this->stock->increase($item->product_id, $item->quantity, StockMovement::TYPE_SALE_CANCEL, [
                    'user_id' => $admin->id,
                    'reference_type' => 'sale',
                    'reference_id' => $locked->id,
                    'reference_no' => $locked->invoice_no,
                    'notes' => 'Pembatalan: '.$reason,
                ]);
            }

            $locked->update([
                'status' => Sale::STATUS_CANCELLED,
                'cancelled_at' => now(),
                'cancelled_by' => $admin->id,
                'cancel_reason' => $reason,
            ]);

            return $locked;
        });
    }

    private function persist(User $cashier, array $data): Sale
    {
        $saleDate = isset($data['sale_date']) ? Carbon::instance($data['sale_date']) : now();

        // 1) Gabungkan baris dengan produk yang sama
        $lines = [];
        foreach ($data['items'] ?? [] as $row) {
            $id = (int) ($row['product_id'] ?? 0);
            $qty = (int) ($row['quantity'] ?? 0);

            if ($id < 1 || $qty < 1) {
                throw new BusinessRuleException('Data barang pada keranjang tidak valid.');
            }

            $lines[$id] = ($lines[$id] ?? 0) + $qty;
        }

        if ($lines === []) {
            throw new BusinessRuleException('Keranjang masih kosong. Tambahkan minimal satu barang.');
        }

        ksort($lines); // urutan product_id tetap -> mencegah deadlock

        // 2) Kunci baris produk (FOR UPDATE) agar stok tidak diubah transaksi lain selama proses ini
        $products = Product::query()
            ->whereIn('id', array_keys($lines))
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        if ($products->count() !== count($lines)) {
            throw new BusinessRuleException('Ada barang pada keranjang yang tidak ditemukan di data produk.');
        }

        // 3) Validasi aturan bisnis & hitung subtotal (harga SELALU dari database)
        $subtotal = 0;
        foreach ($lines as $productId => $qty) {
            $product = $products[$productId];

            if (! $product->is_active) {
                throw new BusinessRuleException('Produk "'.$product->name.'" sedang nonaktif dan tidak dapat dijual.');
            }

            if ($product->stock < $qty) {
                throw new InsufficientStockException($product->name, (int) $product->stock, $qty);
            }

            $subtotal += $product->selling_price * $qty;
        }

        $discount = max(0, (int) ($data['discount'] ?? 0));
        if ($discount > $subtotal) {
            throw new BusinessRuleException('Diskon tidak boleh melebihi subtotal belanja.');
        }
        $total = $subtotal - $discount;

        $method = (string) ($data['payment_method'] ?? '');
        if (! array_key_exists($method, Sale::PAYMENT_METHODS)) {
            throw new BusinessRuleException('Metode pembayaran tidak valid.');
        }

        if ($method === 'tunai') {
            $paid = (int) ($data['paid_amount'] ?? 0);
            if ($paid < $total) {
                throw new BusinessRuleException('Jumlah bayar kurang dari total belanja.');
            }
            $change = $paid - $total;
        } else {
            // Non-tunai: dianggap dibayar pas sebesar total
            $paid = $total;
            $change = 0;
        }

        // 4) Simpan header + rincian + kurangi stok (+ kartu stok)
        $sale = Sale::create([
            'invoice_no' => $this->nextInvoiceNumber($saleDate),
            'user_id' => $cashier->id,
            'customer_id' => $data['customer_id'] ?? null,
            'sale_date' => $saleDate,
            'subtotal' => $subtotal,
            'discount' => $discount,
            'total' => $total,
            'paid_amount' => $paid,
            'change_amount' => $change,
            'payment_method' => $method,
            'status' => Sale::STATUS_COMPLETED,
            'notes' => $data['notes'] ?? null,
        ]);

        foreach ($lines as $productId => $qty) {
            $product = $products[$productId];

            $sale->items()->create([
                'product_id' => $product->id,
                'quantity' => $qty,
                'price' => $product->selling_price,
                'cost_price' => $product->purchase_price,
                'subtotal' => $product->selling_price * $qty,
            ]);

            $this->stock->decrease($product->id, $qty, StockMovement::TYPE_SALE, [
                'user_id' => $cashier->id,
                'reference_type' => 'sale',
                'reference_id' => $sale->id,
                'reference_no' => $sale->invoice_no,
                'moved_at' => $saleDate,
            ]);
        }

        return $sale->load('items.product');
    }

    /** INV-YYYYMMDD-0001, urutan naik per hari. */
    private function nextInvoiceNumber(CarbonInterface $date): string
    {
        $prefix = 'INV-'.$date->format('Ymd').'-';

        $last = Sale::query()
            ->where('invoice_no', 'like', $prefix.'%')
            ->orderByDesc('id')
            ->value('invoice_no');

        $next = $last ? ((int) Str::afterLast($last, '-')) + 1 : 1;

        return $prefix.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }
}
