<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Penghitung nomor dokumen harian (INV-20261201-0007, PO-20261201-0002, ...).
 * Satu baris per "prefix + tanggal"; dikunci per baris agar nomor tidak pernah kembar.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_sequences', function (Blueprint $table) {
            $table->string('sequence_key', 40)->primary();      // contoh: INV-20261201
            $table->unsignedInteger('last_number')->default(0);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_sequences');
    }
};
