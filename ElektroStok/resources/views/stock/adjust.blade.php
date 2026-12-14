@extends('layouts.app')

@section('title', 'Penyesuaian Stok')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Penyesuaian Stok</h1>
        <p class="page-subtitle">Samakan stok di sistem dengan hasil hitung fisik di gudang (stok opname).</p>
    </div>
    <a href="{{ route('stock.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i> Ringkasan Stok</a>
</div>

<div class="row">
    <div class="col-lg-7">
        <div class="card">
            <div class="card-body">
                <form method="POST" action="{{ route('stock.adjust.store') }}" novalidate>
                    @csrf

                    <x-form.select name="product_id" label="Produk" :options="$options" :value="$selected" placeholder="-- Pilih produk --" required help="Angka di dalam kurung adalah stok menurut sistem saat halaman ini dibuka." />
                    <x-form.input name="new_stock" type="number" min="0" step="1" label="Stok Fisik Hasil Hitung" required help="Isi jumlah barang yang benar-benar ada di gudang. Sistem menghitung selisihnya." />
                    <x-form.textarea name="notes" label="Alasan Penyesuaian" rows="3" required help="Contoh: selisih hasil stok opname, barang rusak, barang hilang." />

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary"><i class="bi bi-check2-circle me-1"></i> Simpan Penyesuaian</button>
                        <a href="{{ route('stock.index') }}" class="btn btn-outline-secondary">Batal</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-5 mt-3 mt-lg-0">
        <div class="card">
            <div class="card-header"><i class="bi bi-info-circle me-1"></i> Perlu diketahui</div>
            <div class="card-body small">
                <ul class="mb-0 ps-3">
                    <li>Penyesuaian dicatat pada <strong>kartu stok</strong> lengkap dengan stok sebelum &amp; sesudah, petugas, dan alasannya.</li>
                    <li>Stok baru tidak boleh negatif. Bila stok fisik sama dengan stok sistem, tidak ada yang disimpan.</li>
                    <li>Untuk <strong>barang masuk dari supplier</strong> gunakan menu <em>Pembelian</em>, bukan penyesuaian.</li>
                </ul>
            </div>
        </div>
    </div>
</div>
@endsection
