<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Header transaksi penjualan (satu baris = satu struk/invoice).
 * Rincian barang ada di tabel sale_items.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sales', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_no', 30)->unique();                                   // mis. INV-20261201-0001
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();        // kasir yang melayani
            $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete(); // NULL = pembeli umum
            $table->dateTime('sale_date')->index();
            // Semua uang berupa bilangan bulat Rupiah
            $table->unsignedBigInteger('subtotal')->default(0);
            $table->unsignedBigInteger('discount')->default(0);
            $table->unsignedBigInteger('total')->default(0);
            $table->unsignedBigInteger('paid_amount')->default(0);
            $table->unsignedBigInteger('change_amount')->default(0);
            $table->string('payment_method', 20)->default('tunai');                        // tunai | transfer | qris | debit
            $table->string('status', 20)->default('completed')->index();                   // completed | cancelled
            $table->string('notes', 255)->nullable();
            // Data pembatalan (diisi hanya bila status = cancelled)
            $table->dateTime('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('cancel_reason', 255)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sales');
    }
};
