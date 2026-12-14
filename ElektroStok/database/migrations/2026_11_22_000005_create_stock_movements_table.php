<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kartu stok: catatan SETIAP perubahan stok produk (saldo awal, pembelian, penjualan,
 * pembatalan penjualan, penyesuaian). quantity bertanda: positif = masuk, negatif = keluar.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('type', 20)->index();             // opening | purchase | sale | sale_cancel | adjustment
            $table->integer('quantity');                      // + masuk / - keluar
            $table->unsignedInteger('stock_before');
            $table->unsignedInteger('stock_after');
            $table->string('reference_type', 20)->nullable();   // sale | purchase
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->string('reference_no', 40)->nullable();
            $table->string('notes', 255)->nullable();
            $table->timestamps();
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
    }
};
