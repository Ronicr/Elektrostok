<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Rincian barang pada setiap penjualan.
 * price & cost_price DISALIN saat transaksi, sehingga laporan lama tidak berubah
 * walaupun harga produk di master data diubah kemudian.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sale_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_id')->constrained('sales')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
            $table->unsignedInteger('quantity');
            $table->unsignedBigInteger('price');        // harga jual per unit saat transaksi
            $table->unsignedBigInteger('cost_price');   // harga pokok (HPP) per unit saat transaksi
            $table->unsignedBigInteger('subtotal');     // price x quantity
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sale_items');
    }
};
