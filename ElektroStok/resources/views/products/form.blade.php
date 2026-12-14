@extends('layouts.app')

@section('title', $product->exists ? 'Ubah Produk' : 'Tambah Produk')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">{{ $product->exists ? 'Ubah Produk' : 'Tambah Produk' }}</h1>
        <p class="page-subtitle">Lengkapi informasi barang elektronik.</p>
    </div>
    <a href="{{ route('products.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i> Kembali</a>
</div>

<div class="card" style="max-width:900px">
    <div class="card-body">
        <form method="POST" action="{{ $product->exists ? route('products.update', $product) : route('products.store') }}" novalidate>
            @csrf
            @if ($product->exists)
                @method('PUT')
            @endif

            <h6 class="text-uppercase text-muted small fw-bold mb-3">Informasi Dasar</h6>
            <div class="row">
                <div class="col-md-5">
                    <x-form.input name="sku" label="SKU / Kode Barang" :value="$product->sku" required placeholder="mis. LPT-ASU-001" help="Kode unik; otomatis disimpan huruf besar." />
                </div>
                <div class="col-md-7">
                    <x-form.select name="category_id" label="Kategori" :options="$categories" :value="$product->category_id" placeholder="-- Pilih kategori --" required />
                </div>
            </div>
            <x-form.input name="name" label="Nama Produk" :value="$product->name" required />
            <div class="row">
                <div class="col-md-8"><x-form.input name="brand" label="Merek" :value="$product->brand" placeholder="mis. Samsung" /></div>
                <div class="col-md-4"><x-form.input name="warranty_months" type="number" min="0" label="Garansi (bulan)" :value="$product->warranty_months" required /></div>
            </div>
            <x-form.textarea name="description" label="Deskripsi / Spesifikasi" :value="$product->description" rows="3" />

            <hr class="my-3">
            <h6 class="text-uppercase text-muted small fw-bold mb-3">Harga &amp; Stok</h6>
            <div class="row">
                <div class="col-md-6">
                    <x-form.input name="purchase_price" type="number" min="0" label="Harga Beli (Rp)" :value="$product->purchase_price" required />
                </div>
                <div class="col-md-6">
                    <x-form.input name="selling_price" type="number" min="0" label="Harga Jual (Rp)" :value="$product->selling_price" required />
                </div>
            </div>
            <div class="row">
                <div class="col-md-6">
                    @if ($product->exists)
                        <div class="mb-3">
                            <label class="form-label">Stok Saat Ini</label>
                            <input type="text" class="form-control" value="{{ $product->stock }}" disabled>
                            <div class="form-text">Stok tidak diubah lewat form ini. Stok berubah melalui transaksi pembelian, penjualan, atau penyesuaian stok.</div>
                        </div>
                    @else
                        <x-form.input name="stock" type="number" min="0" label="Stok Awal" :value="$product->stock ?? 0" required help="Hanya diisi saat produk pertama kali dibuat." />
                    @endif
                </div>
                <div class="col-md-6">
                    <x-form.input name="min_stock" type="number" min="0" label="Stok Minimum" :value="$product->min_stock" required help="Produk ditandai 'menipis' bila stok sudah sama atau di bawah angka ini." />
                </div>
            </div>

            <x-form.switch name="is_active" label="Produk aktif (dapat dijual)" :value="$product->is_active" />

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i> Simpan</button>
                <a href="{{ route('products.index') }}" class="btn btn-outline-secondary">Batal</a>
            </div>
        </form>
    </div>
</div>
@endsection
