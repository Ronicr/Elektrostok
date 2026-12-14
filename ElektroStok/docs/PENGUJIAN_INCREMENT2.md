# Templat Pengujian Black-Box - Increment 2 & 3 (Penjualan, Pembelian, Stok, Laporan)

> **Kolom "Hasil Aktual", "Status", dan "Tanggal/Penguji" sengaja KOSONG.** Isi sendiri setelah Anda benar-benar menjalankan tiap skenario
> di aplikasi (jangan menyalin hasil dari orang lain atau dari AI). Status: Lulus / Gagal. Untuk setiap Gagal, catat bukti (tangkapan layar) dan perbaikannya.

Persiapan: `php artisan migrate:fresh --seed`, lalu `php artisan serve`. Akun demo dan hak akses ada di `README.md`.
Penguji: ____________________  Tanggal pengujian: ____________________

## A. Penjualan (login: kasir@elektrostok.test)
| ID | Skenario | Langkah ringkas | Hasil yang diharapkan | Hasil Aktual | Status | Tanggal/Penguji |
|----|----------|-----------------|-----------------------|--------------|--------|-----------------|
| TC-J01 | Cari barang di kasir | Penjualan Baru, ketik "samsung" | Daftar menyempit, hanya barang Samsung tampil | | | |
| TC-J02 | Tambah ke keranjang | Klik "Samsung Galaxy A16 128GB" | Baris keranjang muncul; subtotal & total benar; tombol Simpan masih nonaktif (tunai belum dibayar) | | | |
| TC-J03 | Batas stok | Klik barang bertambah terus sampai melebihi stok | Jumlah berhenti di stok; muncul pesan "Stok ... hanya N unit" | | | |
| TC-J04 | Barang habis | Cari "Charger GaN" | Tombol barang nonaktif, tertulis "Habis" | | | |
| TC-J05 | Bayar tunai | Isi uang diterima >= total | Tombol Simpan aktif; kembalian tampil benar; "Uang pas" mengisi sejumlah total | | | |
| TC-J06 | Bayar non-tunai | Ganti metode ke QRIS | Kolom uang diterima tersembunyi; tombol Simpan aktif | | | |
| TC-J07 | Diskon berlebih | Isi diskon lebih besar dari subtotal | Tombol Simpan nonaktif; muncul pesan diskon | | | |
| TC-J08 | Simpan penjualan | Klik Simpan | Pindah ke invoice `INV-YYYYMMDD-000N`; stok produk berkurang; Kartu Stok (admin/gudang) memuat baris "Penjualan" | | | |
| TC-J09 | Cetak invoice | Klik "Cetak Invoice" | Pratinjau cetak hanya memuat invoice (tanpa menu samping) | | | |
| TC-J10 | Kasir hanya miliknya | Buka invoice milik kasir lain (ubah id pada URL) | Halaman 403 | | | |
| TC-J11 | Pembatalan (admin) | Login admin, buka invoice, Batalkan + alasan | Status "Dibatalkan"; stok kembali; kartu stok memuat "Pembatalan Penjualan"; tombol Batalkan hilang | | | |
| TC-J12 | Alasan pembatalan kosong | Kirim modal tanpa alasan | Muncul pesan validasi dan jendela pembatalan terbuka kembali | | | |
| TC-J13 | Dua kasir, stok terakhir | Pilih barang bersisa 1 unit; buka kasir di 2 browser; simpan keduanya | Satu berhasil, satunya mendapat pesan stok tidak mencukupi; stok tidak minus | | | |
| TC-J14 | Filter riwayat | Cari invoice; filter tanggal/metode/status | Tabel dan ringkasan di atas tabel mengikuti filter | | | |

## B. Pembelian (login: gudang@elektrostok.test)
| ID | Skenario | Langkah ringkas | Hasil yang diharapkan | Hasil Aktual | Status | Tanggal/Penguji |
|----|----------|-----------------|-----------------------|--------------|--------|-----------------|
| TC-B01 | Pembelian 1 barang | Pembelian Baru: supplier, produk, jumlah 10, harga | Total benar; setelah Simpan tampil detail `PO-YYYYMMDD-000N`; stok bertambah; harga beli produk berubah | | | |
| TC-B02 | Produk dobel | Pilih produk yang sama di dua baris | Ditolak dengan pesan produk sudah ada di baris lain | | | |
| TC-B03 | Baris tidak lengkap | Biarkan satu baris tanpa produk atau jumlah 0 | Tombol Simpan nonaktif dan ada petunjuk | | | |
| TC-B04 | Tanggal masa depan | Ketik tanggal lebih dari hari ini | Server menolak: tanggal tidak boleh melebihi hari ini | | | |
| TC-B05 | Harga beli > harga jual | Isi harga beli lebih tinggi dari harga jual | Setelah Simpan muncul peringatan kuning agar memeriksa harga jual | | | |
| TC-B06 | Akses kasir | Login kasir, buka /purchases | Halaman 403 | | | |

## C. Stok (login: gudang@elektrostok.test atau admin)
| ID | Skenario | Langkah ringkas | Hasil yang diharapkan | Hasil Aktual | Status | Tanggal/Penguji |
|----|----------|-----------------|-----------------------|--------------|--------|-----------------|
| TC-K01 | Ringkasan stok | Filter Menipis / Habis | Tabel dan tiga kartu ringkasan mengikuti filter | | | |
| TC-K02 | Penyesuaian stok | Pilih produk, isi stok fisik berbeda, alasan >= 5 huruf | Stok berubah; kartu stok memuat "Penyesuaian Stok" dengan selisih bertanda +/- | | | |
| TC-K03 | Stok fisik sama | Isi stok fisik sama dengan stok sistem | Pesan "Stok fisik sama dengan stok di sistem..." dan tidak ada yang tersimpan | | | |
| TC-K04 | Alasan terlalu pendek | Isi alasan kurang dari 5 karakter | Pesan validasi pada kolom alasan | | | |
| TC-K05 | Kartu stok | Filter per produk / jenis / tanggal | Baris sesuai filter; tautan referensi ke invoice (admin) dan pembelian bekerja | | | |
| TC-K06 | Saldo awal | Tambah produk baru dengan stok awal 5 | Kartu stok produk memuat "Saldo Awal" +5 | | | |
| TC-K07 | Hapus produk | Hapus produk yang pernah terjual lalu produk baru tanpa transaksi | Yang pertama ditolak dengan saran nonaktifkan; yang kedua terhapus | | | |

## D. Dashboard & hak akses
| ID | Skenario | Langkah ringkas | Hasil yang diharapkan | Hasil Aktual | Status | Tanggal/Penguji |
|----|----------|-----------------|-----------------------|--------------|--------|-----------------|
| TC-D01 | Dashboard admin | Login admin | Kartu omzet hari ini/bulan ini, laba kotor, pembelian bulan ini; tabel transaksi & pergerakan stok terbaru | | | |
| TC-D02 | Dashboard kasir | Login kasir | Hanya omzet milik kasir itu; tanpa laba/harga beli | | | |
| TC-D03 | Dashboard gudang | Login gudang | Kartu stok & pembelian bulan ini, pergerakan stok; tanpa data penjualan | | | |
| TC-A01 | Matriks akses | Gudang buka /sales/create; kasir buka /stock | Keduanya 403 | | | |

## E. Laporan & grafik (Increment 3)
| ID | Skenario | Langkah ringkas | Hasil yang diharapkan | Hasil Aktual | Status | Tanggal/Penguji |
|----|----------|-----------------|-----------------------|--------------|--------|-----------------|
| TC-L01 | Hak akses laporan | Kasir buka /reports/sales, /reports/purchases, /reports/stock; Gudang buka /reports/sales | Semuanya halaman 403; Gudang dapat membuka laporan pembelian dan stok | | | |
| TC-L02 | Laporan penjualan default | Login admin, menu Laporan Penjualan | Periode awal bulan s.d. hari ini; 6 kartu ringkasan, grafik omzet, tabel rekap, produk terlaris tampil | | | |
| TC-L03 | Kebenaran angka | Pilih satu hari yang hanya punya 1 transaksi; bandingkan dengan invoice tersebut | Omzet = total invoice; laba kotor = omzet - jumlah (harga pokok x jumlah barang) | | | |
| TC-L04 | Pembatalan tidak dihitung | Catat omzet, batalkan satu penjualan, buka laporan lagi | Omzet turun sebesar total transaksi itu; kartu "dibatalkan" bertambah 1 | | | |
| TC-L05 | Filter | Filter per kasir, lalu per metode bayar | Angka dan tabel mengikuti filter | | | |
| TC-L06 | Rentang tidak wajar | Tanggal awal > tanggal akhir; lalu rentang lebih dari 1 tahun | Dipertukarkan dengan peringatan; rentang dibatasi 366 hari dengan peringatan | | | |
| TC-L07 | Ekspor CSV penjualan | Klik CSV Rekap Harian dan CSV Detail Transaksi, buka di Excel | File terbuka rapi (kolom terpisah, huruf benar); jumlah sama dengan tampilan | | | |
| TC-L08 | Laporan pembelian | Buka Laporan Pembelian (admin/gudang) | Total pengeluaran = jumlah total semua pembelian pada periode; rekap per supplier benar | | | |
| TC-L09 | Laporan stok | Buka Laporan Stok, filter Menipis | Nilai persediaan = jumlah (stok x harga beli); daftar sesuai filter; CSV sama dengan tampilan | | | |
| TC-L10 | Cetak laporan | Klik Cetak / Simpan PDF | Pratinjau cetak memuat kop (nama toko, periode, pencetak) tanpa menu samping dan tombol | | | |
| TC-G01 | Grafik dashboard admin | Login admin | Tampil grafik omzet 14 hari, 5 produk terlaris, nilai persediaan per kategori | | | |
| TC-G02 | Grafik per peran | Login kasir; login gudang | Kasir hanya melihat grafik omzet miliknya; Gudang hanya grafik nilai persediaan | | | |
| TC-G03 | Tooltip grafik | Arahkan kursor ke sebuah batang | Muncul keterangan label dan nilai | | | |
