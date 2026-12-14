<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Urutan penting: kategori sebelum produk; saldo awal stok sebelum transaksi dummy.
     * Seeder ini aman dijalankan berulang (memakai updateOrCreate/firstOrCreate).
     */
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            CategorySeeder::class,
            SupplierSeeder::class,
            CustomerSeeder::class,
            ProductSeeder::class,
            StockOpeningSeeder::class,
            TransactionSeeder::class,
        ]);
    }
}
