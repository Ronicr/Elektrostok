# ElektroStok

**Sistem Informasi Penjualan, Manajemen Stok, dan Pelaporan Barang Elektronik Berbasis Web menggunakan Laravel.**

ElektroStok membantu toko elektronik mengelola produk, pelanggan, pemasok, transaksi penjualan, pembelian, pergerakan stok, dan laporan.
Source code ini menggabungkan pengembangan Increment 1, Increment 2, dan Increment 3 dalam satu aplikasi.

## Teknologi

- PHP 8.2 atau lebih baru.
- Laravel Framework **11.57.2** (sesuai `composer.lock`; `composer.json` menggunakan batas `^11.0`).
- MySQL atau MariaDB.
- Laravel Blade, Eloquent ORM, migration, dan seeder.
- Bootstrap 5.3, Bootstrap Icons, HTML, CSS, dan JavaScript.

## Cakupan Increment

| Increment | Cakupan |
|---|---|
| 1 | Autentikasi, tiga peran pengguna, dashboard, dan master data produk, kategori, supplier, pelanggan, serta pengguna. |
| 2 | Penjualan/POS dan invoice, pembelian/barang masuk, kartu stok, penyesuaian stok, pembatalan transaksi, dan aturan stok. |
| 3 | Laporan penjualan/laba, pembelian, dan stok; ekspor/cetak laporan; grafik dashboard. |

Setiap increment tetap perlu didukung bukti implementasi, pengujian, evaluasi, dan riwayat perubahan Git.

## Instalasi lokal (Windows/XAMPP)

1. Pastikan PHP 8.2+, Composer, Git, dan MySQL/MariaDB tersedia.
2. Buka terminal di folder proyek, lalu jalankan:

   ```bash
   composer install
   copy .env.example .env
   php artisan key:generate
   ```

3. Buat database bernama `db_elektrostok` melalui phpMyAdmin dengan collation `utf8mb4_unicode_ci`.
4. Periksa pengaturan `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD` di `.env`.
5. Jalankan migration dan data awal:

   ```bash
   php artisan migrate --seed
   php artisan serve
   ```

6. Buka `http://127.0.0.1:8000`.

Jangan mengganti `.env` dengan file dari komputer orang lain. Setiap anggota membuat `.env` lokal sendiri berdasarkan `.env.example`.

## Akun demo

| Peran | Email | Password |
|---|---|---|
| Administrator | `admin@elektrostok.test` | `password` |
| Kasir | `kasir@elektrostok.test`, `kasir2@elektrostok.test` | `password` |
| Petugas Gudang | `gudang@elektrostok.test` | `password` |

Akun tersebut untuk pengujian lokal. Ganti password sebelum penggunaan nyata atau deployment.

## Pengujian

Jalankan:

```bash
php artisan test
```

Konfigurasi PHPUnit mengarahkan pengujian ke SQLite in-memory agar pengujian tidak memakai database MySQL lokal di `.env`. Pastikan ekstensi PHP `pdo_sqlite` dan `sqlite3` aktif. PHPUnit juga memerlukan ekstensi PHP yang diwajibkan oleh versi dependensi yang terpasang.

Pengujian manual Increment 2 dan 3 serta skenario tambahan tersedia di `docs/PENGUJIAN_INCREMENT2.md` dan direktori `tests/Feature`.

## GitHub dan keamanan

- Unggah source code, migration, seeder, dokumentasi, dan pengujian.
- Jangan unggah `.env`, `vendor/`, file ZIP, log, atau cache hasil eksekusi. Aturan `.gitignore` sudah mengecualikan item-item lokal tersebut.
- `composer.lock` tetap disertakan agar versi dependensi konsisten.
- Gunakan branch dan Pull Request; jangan bekerja langsung di `main`.
- Simpan riwayat commit Increment 1, Increment 2, Increment 3, dan integrasi/pengujian akhir sebagai bukti proses incremental.

## Catatan database

`php artisan migrate:fresh --seed` menghapus seluruh tabel dan data pada database yang dipilih. Gunakan hanya pada database lokal yang memang boleh di-reset, bukan pada database yang berisi data penting atau server deployment.
