<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    /**
     * Data produk dummy (harga dalam Rupiah, hanya untuk demo).
     * Format: [kategori, SKU, nama, merek, harga beli, harga jual, stok awal, stok minimum, garansi (bulan)]
     */
    public function run(): void
    {
        $rows = [
            // Laptop & Komputer
            ['Laptop & Komputer', 'LPT-ASU-001', 'Asus Vivobook 14 A1404', 'Asus', 7200000, 7899000, 12, 3, 24],
            ['Laptop & Komputer', 'LPT-LEN-001', 'Lenovo IdeaPad Slim 3', 'Lenovo', 6800000, 7499000, 10, 3, 24],
            ['Laptop & Komputer', 'LPT-HP-001', 'HP 14s Core i5', 'HP', 8100000, 8899000, 8, 3, 24],
            ['Laptop & Komputer', 'LPT-ACE-001', 'Acer Aspire 5 Slim', 'Acer', 7600000, 8350000, 9, 3, 24],
            ['Laptop & Komputer', 'PRT-EPS-001', 'Printer Epson L3250 All-in-One', 'Epson', 2350000, 2699000, 14, 4, 12],
            // Smartphone & Tablet
            ['Smartphone & Tablet', 'HP-SAM-001', 'Samsung Galaxy A16 128GB', 'Samsung', 2750000, 3049000, 20, 5, 12],
            ['Smartphone & Tablet', 'HP-XIA-001', 'Xiaomi Redmi Note 14 8/256', 'Xiaomi', 3250000, 3599000, 18, 5, 12],
            ['Smartphone & Tablet', 'HP-OPP-001', 'OPPO A60 8/128', 'OPPO', 2600000, 2899000, 15, 5, 12],
            ['Smartphone & Tablet', 'HP-VIV-001', 'vivo Y29 8/256', 'vivo', 2900000, 3199000, 14, 5, 12],
            ['Smartphone & Tablet', 'TAB-SAM-001', 'Samsung Galaxy Tab A9+ 64GB', 'Samsung', 2950000, 3299000, 7, 3, 12],
            ['Smartphone & Tablet', 'TAB-XIA-001', 'Xiaomi Pad 6 8/256', 'Xiaomi', 4700000, 5199000, 4, 3, 12],
            // Televisi & Monitor
            ['Televisi & Monitor', 'TV-SAM-001', 'Samsung Smart TV 43" 4K', 'Samsung', 4950000, 5499000, 6, 2, 12],
            ['Televisi & Monitor', 'TV-LG-001', 'LG Smart TV 50" 4K UHD', 'LG', 6350000, 6999000, 5, 2, 12],
            ['Televisi & Monitor', 'TV-POL-001', 'Polytron LED TV 32"', 'Polytron', 1650000, 1899000, 10, 3, 12],
            ['Televisi & Monitor', 'MON-LG-001', 'Monitor LG 24" IPS Full HD', 'LG', 1450000, 1699000, 12, 4, 12],
            ['Televisi & Monitor', 'MON-AOC-001', 'Monitor AOC 27" 75Hz', 'AOC', 1850000, 2149000, 6, 3, 12],
            // Audio & Speaker
            ['Audio & Speaker', 'AUD-JBL-001', 'Speaker Bluetooth JBL Go 4', 'JBL', 650000, 799000, 25, 8, 12],
            ['Audio & Speaker', 'AUD-SON-001', 'Headphone Sony WH-CH520', 'Sony', 750000, 899000, 16, 5, 12],
            ['Audio & Speaker', 'AUD-XIA-001', 'Earbuds Xiaomi Redmi Buds 6', 'Xiaomi', 280000, 349000, 30, 10, 6],
            // Peralatan Dapur
            ['Peralatan Dapur', 'DPR-MIY-001', 'Rice Cooker Miyako 1.8L', 'Miyako', 320000, 389000, 22, 6, 12],
            ['Peralatan Dapur', 'DPR-PHI-001', 'Air Fryer Philips 4.1L', 'Philips', 1150000, 1399000, 9, 3, 24],
            ['Peralatan Dapur', 'DPR-SHA-001', 'Microwave Sharp 20L', 'Sharp', 1050000, 1249000, 7, 3, 12],
            ['Peralatan Dapur', 'DPR-OXO-001', 'Blender Oxone 1.5L', 'Oxone', 330000, 419000, 11, 4, 12],
            // Peralatan Rumah Tangga
            ['Peralatan Rumah Tangga', 'RT-PAN-001', 'Mesin Cuci Panasonic 8 kg', 'Panasonic', 3450000, 3799000, 5, 2, 24],
            ['Peralatan Rumah Tangga', 'RT-SHA-001', 'Kulkas Sharp 2 Pintu 180L', 'Sharp', 2950000, 3299000, 4, 2, 24],
            ['Peralatan Rumah Tangga', 'RT-MAS-001', 'Kipas Angin Berdiri Maspion', 'Maspion', 280000, 349000, 18, 6, 12],
            ['Peralatan Rumah Tangga', 'RT-DAI-001', 'AC Daikin 1 PK Inverter', 'Daikin', 4850000, 5399000, 2, 2, 36],
            // Aksesoris & Periferal
            ['Aksesoris & Periferal', 'ACC-LOG-001', 'Mouse Wireless Logitech M331', 'Logitech', 150000, 199000, 40, 10, 12],
            ['Aksesoris & Periferal', 'ACC-ANK-001', 'Power Bank Anker 20.000 mAh', 'Anker', 420000, 529000, 24, 8, 18],
            ['Aksesoris & Periferal', 'ACC-SAN-001', 'Flashdisk SanDisk 64GB', 'SanDisk', 75000, 99000, 60, 15, 60],
            ['Aksesoris & Periferal', 'ACC-KEY-001', 'Keyboard Bluetooth Logitech K380', 'Logitech', 350000, 429000, 3, 5, 12],
            ['Aksesoris & Periferal', 'ACC-CHG-001', 'Charger GaN 65W Baseus', 'Baseus', 220000, 289000, 0, 5, 12],
            // Jaringan & Perangkat Pintar
            ['Jaringan & Perangkat Pintar', 'NET-TPL-001', 'Router TP-Link Archer C6', 'TP-Link', 450000, 549000, 15, 5, 36],
            ['Jaringan & Perangkat Pintar', 'NET-TPL-002', 'Smart Plug TP-Link Tapo P100', 'TP-Link', 110000, 149000, 20, 6, 12],
            ['Jaringan & Perangkat Pintar', 'NET-IMO-001', 'CCTV IP Camera Imou 2MP', 'Imou', 320000, 399000, 13, 4, 12],
        ];

        $categoryIds = Category::pluck('id', 'name');

        foreach ($rows as [$category, $sku, $name, $brand, $buy, $sell, $stock, $min, $warranty]) {
            $product = Product::firstOrNew(['sku' => $sku]);

            $product->fill([
                'category_id' => $categoryIds[$category],
                'name' => $name,
                'brand' => $brand,
                'description' => 'Produk baru, bergaransi resmi distributor.',
                'purchase_price' => $buy,
                'selling_price' => $sell,
                'min_stock' => $min,
                'warranty_months' => $warranty,
                'is_active' => true,
            ]);

            // Stok awal HANYA diisi saat produk pertama kali dibuat. Setelah itu stok hanya boleh
            // berubah lewat transaksi, jadi menjalankan seeder ulang tidak merusak kartu stok.
            if (! $product->exists) {
                $product->stock = $stock;
            }

            $product->save();
        }
    }
}
