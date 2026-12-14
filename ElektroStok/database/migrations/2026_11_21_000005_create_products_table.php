<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained('categories')->restrictOnDelete();
            $table->string('sku', 50)->unique();
            $table->string('name', 150)->index();
            $table->string('brand', 100)->nullable();
            $table->text('description')->nullable();
            // Uang disimpan sebagai bilangan bulat Rupiah (tanpa desimal) agar tidak ada selisih pembulatan
            $table->unsignedBigInteger('purchase_price')->default(0);   // harga beli (HPP)
            $table->unsignedBigInteger('selling_price')->default(0);    // harga jual
            $table->unsignedInteger('stock')->default(0);
            $table->unsignedInteger('min_stock')->default(5);           // batas stok menipis
            $table->unsignedSmallInteger('warranty_months')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
