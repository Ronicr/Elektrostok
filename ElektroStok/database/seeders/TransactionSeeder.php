<?php

namespace Database\Seeders;

use App\Exceptions\BusinessRuleException;
use App\Exceptions\InsufficientStockException;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\Supplier;
use App\Models\User;
use App\Services\PurchaseService;
use App\Services\SaleService;
use Illuminate\Database\Seeder;

class TransactionSeeder extends Seeder
{
    /**
     * Data transaksi DUMMY (pembelian + penjualan 3 minggu terakhir) agar dashboard & laporan tidak kosong.
     * Dibuat lewat PurchaseService/SaleService sehingga stok & kartu stok ikut tercatat dengan benar.
     * Hanya berjalan bila belum ada transaksi sama sekali (aman dijalankan berulang).
     */
    public function run(): void
    {
        if (Sale::query()->exists() || Purchase::query()->exists()) {
            $this->command?->warn('Transaksi sudah ada, seeder transaksi dilewati agar data tidak dobel.');

            return;
        }

        $admin = User::query()->where('email', 'admin@elektrostok.test')->first();
        $gudang = User::query()->where('email', 'gudang@elektrostok.test')->first();

        if (! $admin || ! $gudang) {
            $this->command?->warn('Akun demo belum ada (jalankan UserSeeder dulu). Seeder transaksi dilewati.');

            return;
        }

        $cashiers = User::query()->whereIn('email', ['kasir@elektrostok.test', 'kasir2@elektrostok.test'])->get()->keyBy('email');
        $productIds = Product::query()->pluck('id', 'sku');
        $prices = Product::query()->pluck('selling_price', 'sku');
        $suppliers = Supplier::query()->pluck('id', 'name');
        $customers = Customer::query()->pluck('id', 'name');

        $purchaseService = app(PurchaseService::class);
        $saleService = app(SaleService::class);

        // [hari lalu, supplier, catatan, [[sku, jumlah, harga beli], ...]]
        $purchases = [
            [19, 'PT Sumatera Teknologi Mandiri', 'Restok laptop & printer', [['LPT-ASU-001', 6, 7200000], ['LPT-LEN-001', 4, 6800000], ['PRT-EPS-001', 6, 2350000]]],
            [16, 'CV Mitra Digital Jaya', 'Restok smartphone & aksesoris', [['HP-SAM-001', 10, 2750000], ['HP-XIA-001', 8, 3250000], ['AUD-XIA-001', 20, 280000], ['ACC-LOG-001', 20, 150000]]],
            [12, 'PT Indo Elektrindo Utama', 'Restok TV & peralatan rumah tangga', [['TV-SAM-001', 4, 4950000], ['TV-LG-001', 3, 6350000], ['RT-PAN-001', 3, 3450000], ['RT-SHA-001', 2, 2950000]]],
            [8, 'UD Sinar Elektronik', null, [['DPR-MIY-001', 12, 320000], ['RT-MAS-001', 10, 280000], ['AUD-JBL-001', 10, 650000]]],
            [4, 'PT Hasta Distribusi Gadget', 'Restok power bank, router, flashdisk', [['ACC-ANK-001', 12, 420000], ['NET-TPL-001', 8, 450000], ['ACC-SAN-001', 30, 75000]]],
        ];

        // [hari lalu, jam "HH:MM" atau menit lalu (untuk hari ini), email kasir, pelanggan, metode, diskon, [[sku, jumlah], ...], alasan batal]
        $sales = [
            [20, '10:15', 'kasir@elektrostok.test', null, 'tunai', 0, [['HP-SAM-001', 1], ['ACC-SAN-001', 2]], null],
            [20, '14:40', 'kasir2@elektrostok.test', 'Andi Saputra', 'qris', 0, [['AUD-XIA-001', 2], ['ACC-LOG-001', 1]], null],
            [19, '11:05', 'kasir@elektrostok.test', null, 'tunai', 0, [['LPT-ASU-001', 1]], null],
            [18, '09:50', 'kasir2@elektrostok.test', 'CV Karya Mandiri', 'transfer', 50000, [['MON-LG-001', 3], ['ACC-LOG-001', 3]], null],
            [18, '15:20', 'kasir@elektrostok.test', null, 'debit', 0, [['AUD-JBL-001', 2]], null],
            [17, '13:10', 'kasir2@elektrostok.test', 'Siti Rahmawati', 'tunai', 0, [['HP-XIA-001', 1], ['ACC-ANK-001', 1]], null],
            [16, '10:30', 'kasir@elektrostok.test', null, 'qris', 0, [['DPR-MIY-001', 2], ['RT-MAS-001', 1]], null],
            [15, '16:05', 'kasir2@elektrostok.test', 'PT Maju Bersama', 'transfer', 250000, [['LPT-LEN-001', 2], ['PRT-EPS-001', 1]], null],
            [14, '11:45', 'kasir@elektrostok.test', 'Dewi Lestari', 'tunai', 0, [['TV-POL-001', 1]], null],
            [13, '14:25', 'kasir2@elektrostok.test', null, 'qris', 0, [['HP-OPP-001', 2], ['ACC-SAN-001', 3]], null],
            [12, '10:00', 'kasir@elektrostok.test', null, 'tunai', 0, [['NET-TPL-001', 1], ['NET-TPL-002', 2]], null],
            [11, '15:35', 'kasir2@elektrostok.test', 'Andi Saputra', 'debit', 0, [['TAB-SAM-001', 1]], null],
            [10, '09:40', 'kasir@elektrostok.test', null, 'tunai', 0, [['DPR-PHI-001', 1], ['DPR-OXO-001', 1]], null],
            [10, '13:55', 'kasir2@elektrostok.test', null, 'qris', 0, [['HP-VIV-001', 1], ['ACC-LOG-001', 2]], null],
            [9, '11:20', 'kasir@elektrostok.test', 'CV Karya Mandiri', 'transfer', 100000, [['MON-AOC-001', 2], ['ACC-LOG-001', 2]], null],
            [8, '14:10', 'kasir2@elektrostok.test', null, 'tunai', 0, [['RT-PAN-001', 1]], null],
            [7, '10:45', 'kasir@elektrostok.test', 'Siti Rahmawati', 'qris', 0, [['AUD-SON-001', 1], ['AUD-XIA-001', 3]], null],
            [6, '12:00', 'kasir@elektrostok.test', null, 'debit', 0, [['LPT-ACE-001', 1]], null],
            [6, '16:30', 'kasir2@elektrostok.test', null, 'tunai', 0, [['TV-SAM-001', 1]], 'Pelanggan membatalkan pembelian sebelum barang diambil'],
            [5, '09:35', 'kasir2@elektrostok.test', 'PT Maju Bersama', 'transfer', 0, [['LPT-HP-001', 2], ['ACC-ANK-001', 2]], null],
            [4, '13:20', 'kasir@elektrostok.test', null, 'tunai', 0, [['HP-SAM-001', 2]], null],
            [4, '15:50', 'kasir2@elektrostok.test', 'Dewi Lestari', 'qris', 0, [['DPR-SHA-001', 1], ['DPR-MIY-001', 2]], null],
            [3, '10:10', 'kasir@elektrostok.test', null, 'tunai', 0, [['ACC-KEY-001', 1], ['ACC-SAN-001', 4]], null],
            [3, '14:30', 'kasir2@elektrostok.test', null, 'debit', 0, [['RT-SHA-001', 2]], null],
            [2, '11:40', 'kasir@elektrostok.test', 'Andi Saputra', 'tunai', 0, [['HP-XIA-001', 2], ['AUD-XIA-001', 4]], null],
            [2, '16:15', 'kasir2@elektrostok.test', null, 'qris', 0, [['MON-LG-001', 1]], null],
            [1, '10:25', 'kasir@elektrostok.test', null, 'tunai', 0, [['RT-DAI-001', 1]], null],
            [1, '14:50', 'kasir2@elektrostok.test', 'CV Karya Mandiri', 'transfer', 150000, [['TV-LG-001', 2], ['ACC-LOG-001', 4]], null],
            [0, 180, 'kasir@elektrostok.test', null, 'tunai', 0, [['AUD-JBL-001', 1], ['ACC-SAN-001', 2]], null],
            [0, 95, 'kasir2@elektrostok.test', 'Siti Rahmawati', 'qris', 0, [['TAB-XIA-001', 2]], null],
            [0, 20, 'kasir@elektrostok.test', null, 'tunai', 0, [['NET-IMO-001', 1], ['NET-TPL-002', 1]], null],
        ];

        $purchaseCount = 0;
        foreach ($purchases as [$daysAgo, $supplierName, $note, $items]) {
            $lines = [];
            foreach ($items as [$sku, $quantity, $price]) {
                if ($productIds->has($sku)) {
                    $lines[] = ['product_id' => $productIds->get($sku), 'quantity' => $quantity, 'purchase_price' => $price];
                }
            }

            if ($lines === [] || ! $suppliers->has($supplierName)) {
                continue;
            }

            try {
                $purchaseService->create($gudang, [
                    'supplier_id' => $suppliers->get($supplierName),
                    'purchase_date' => now()->subDays($daysAgo)->startOfDay(),
                    'notes' => $note,
                    'items' => $lines,
                ]);
                $purchaseCount++;
            } catch (BusinessRuleException $e) {
                $this->command?->warn('Pembelian dummy dilewati: '.$e->getMessage());
            }
        }

        $saleCount = 0;
        foreach ($sales as [$daysAgo, $time, $cashierEmail, $customerName, $method, $discount, $items, $cancelReason]) {
            $cashier = $cashiers->get($cashierEmail);
            $lines = [];
            $subtotal = 0;

            foreach ($items as [$sku, $quantity]) {
                if ($productIds->has($sku)) {
                    $lines[] = ['product_id' => $productIds->get($sku), 'quantity' => $quantity];
                    $subtotal += $prices->get($sku) * $quantity;
                }
            }

            if (! $cashier || $lines === []) {
                continue;
            }

            if (is_int($time)) {
                $saleDate = now()->subMinutes($time);
            } else {
                [$hour, $minute] = array_map('intval', explode(':', $time));
                $saleDate = now()->subDays($daysAgo)->setTime($hour, $minute, 0);
            }

            $total = max(0, $subtotal - $discount);

            try {
                $sale = $saleService->create($cashier, [
                    'customer_id' => $customerName !== null ? $customers->get($customerName) : null,
                    'payment_method' => $method,
                    'discount' => $discount,
                    // Tunai: dibulatkan ke atas kelipatan Rp 50.000 agar ada uang kembalian
                    'paid_amount' => $method === 'tunai' ? (int) (ceil($total / 50000) * 50000) : null,
                    'sale_date' => $saleDate,
                    'items' => $lines,
                ]);
                $saleCount++;

                if ($cancelReason !== null) {
                    $saleService->cancel($sale, $admin, $cancelReason);
                }
            } catch (InsufficientStockException|BusinessRuleException $e) {
                $this->command?->warn('Penjualan dummy dilewati: '.$e->getMessage());
            }
        }

        $this->command?->info("Transaksi dummy dibuat: {$purchaseCount} pembelian, {$saleCount} penjualan.");
    }
}
