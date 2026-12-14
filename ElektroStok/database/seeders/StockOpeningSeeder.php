<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Services\StockService;
use Illuminate\Database\Seeder;

class StockOpeningSeeder extends Seeder
{
    /**
     * Mencatat saldo awal stok pada kartu stok untuk produk yang BELUM punya riwayat.
     * Aman dijalankan berulang (produk yang sudah punya riwayat dilewati).
     * Dipakai juga bila data Increment 1 sudah ada:  php artisan db:seed --class=StockOpeningSeeder
     */
    public function run(): void
    {
        $service = app(StockService::class);

        // Tanggal saldo awal dibuat 30 hari ke belakang agar urut dengan transaksi dummy yang menyusul
        $openingDate = now()->subDays(30)->setTime(8, 0, 0);

        $products = Product::query()
            ->where('stock', '>', 0)
            ->whereDoesntHave('stockMovements')
            ->orderBy('id')
            ->get();

        foreach ($products as $product) {
            $service->recordOpening($product, null, $openingDate);
        }

        $this->command?->info('Saldo awal stok tercatat untuk '.$products->count().' produk.');
    }
}
