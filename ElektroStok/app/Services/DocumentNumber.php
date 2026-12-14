<?php

namespace App\Services;

use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use LogicException;

/**
 * Penomoran dokumen harian yang AMAN untuk transaksi bersamaan (mis. INV-20261201-0007).
 *
 * Cara kerja: satu baris di tabel document_sequences untuk setiap "prefix + tanggal".
 * UPDATE pada baris itu mengunci baris sampai transaksi selesai, sehingga dua transaksi tidak pernah
 * mendapat nomor yang sama. Berbeda dengan "SELECT MAX(...) FOR UPDATE", cara ini tidak memicu
 * deadlock gap-lock pada MySQL/MariaDB ketika banyak kasir menyimpan transaksi bersamaan.
 *
 * Pemakaian:
 *   DocumentNumber::ensure('INV', $now);          // SEBELUM DB::transaction()
 *   DB::transaction(fn () => DocumentNumber::next('INV', $now));   // DI DALAM transaksi
 */
class DocumentNumber
{
    /** Pastikan baris penghitung untuk hari tsb ada. Dipanggil DI LUAR transaksi (langsung tersimpan). */
    public static function ensure(string $prefix, CarbonInterface $date): void
    {
        DB::table('document_sequences')->insertOrIgnore([
            'sequence_key' => self::key($prefix, $date),
            'last_number' => 0,
        ]);
    }

    /** Ambil nomor berikutnya. Wajib di dalam DB::transaction(); bila transaksi batal, nomor ikut batal (tanpa celah). */
    public static function next(string $prefix, CarbonInterface $date): string
    {
        if (DB::transactionLevel() < 1) {
            throw new LogicException('DocumentNumber::next() wajib dipanggil di dalam DB::transaction().');
        }

        $key = self::key($prefix, $date);
        $increment = fn () => DB::table('document_sequences')
            ->where('sequence_key', $key)
            ->update(['last_number' => DB::raw('last_number + 1')]);

        if ($increment() === 0) {   // cadangan: baris belum ada (mis. lintas tengah malam)
            self::ensure($prefix, $date);
            $increment();
        }

        $number = (int) DB::table('document_sequences')->where('sequence_key', $key)->value('last_number');

        return $key.'-'.str_pad((string) $number, 4, '0', STR_PAD_LEFT);
    }

    private static function key(string $prefix, CarbonInterface $date): string
    {
        return $prefix.'-'.$date->format('Ymd');
    }
}
