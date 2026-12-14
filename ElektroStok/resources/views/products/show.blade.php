@extends('layouts.app')

@section('title', $product->name)

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">{{ $product->name }}</h1>
        <p class="page-subtitle">{{ $product->sku }} &middot; {{ $product->category->name }}</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('products.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i> Kembali</a>
        @role('admin', 'gudang')
            <a href="{{ route('stock.movements', ['product_id' => $product->id]) }}" class="btn btn-outline-secondary"><i class="bi bi-journal-text me-1"></i> Kartu Stok</a>
            <a href="{{ route('stock.adjust', ['product_id' => $product->id]) }}" class="btn btn-outline-primary"><i class="bi bi-sliders me-1"></i> Sesuaikan Stok</a>
            <a href="{{ route('products.edit', $product) }}" class="btn btn-primary"><i class="bi bi-pencil-square me-1"></i> Ubah</a>
        @endrole
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-8">
        <div class="card h-100">
            <div class="card-header">Informasi Produk</div>
            <div class="card-body">
                <dl class="row mb-0">
                    <dt class="col-sm-4">SKU</dt>
                    <dd class="col-sm-8">{{ $product->sku }}</dd>

                    <dt class="col-sm-4">Nama Produk</dt>
                    <dd class="col-sm-8">{{ $product->name }}</dd>

                    <dt class="col-sm-4">Merek</dt>
                    <dd class="col-sm-8">{{ $product->brand ?: '-' }}</dd>

                    <dt class="col-sm-4">Kategori</dt>
                    <dd class="col-sm-8">{{ $product->category->name }}</dd>

                    <dt class="col-sm-4">Garansi</dt>
                    <dd class="col-sm-8">{{ $product->warranty_months > 0 ? $product->warranty_months.' bulan' : 'Tanpa garansi' }}</dd>

                    <dt class="col-sm-4">Status</dt>
                    <dd class="col-sm-8">
                        @if ($product->is_active)
                            <span class="badge text-bg-success">Aktif</span>
                        @else
                            <span class="badge text-bg-secondary">Nonaktif</span>
                        @endif
                    </dd>

                    <dt class="col-sm-4">Deskripsi</dt>
                    <dd class="col-sm-8">{!! nl2br(e($product->description ?: '-')) !!}</dd>

                    <dt class="col-sm-4">Terakhir diperbarui</dt>
                    <dd class="col-sm-8 text-muted">{{ $product->updated_at->translatedFormat('d F Y, H:i') }} WIB</dd>
                </dl>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card mb-3">
            <div class="card-header">Stok</div>
            <div class="card-body text-center">
                <div class="display-5 fw-bold">{{ $product->stock }}</div>
                <span class="badge {{ $product->stock_badge_class }} mb-2">{{ ucfirst($product->stock_status) }}</span>
                <div class="small text-muted">Stok minimum: {{ $product->min_stock }}</div>
            </div>
        </div>
        <div class="card">
            <div class="card-header">Harga</div>
            <div class="card-body">
                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted">Harga Jual</span>
                    <span class="fw-bold">@rupiah($product->selling_price)</span>
                </div>
                @role('admin', 'gudang')
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Harga Beli</span>
                        <span>@rupiah($product->purchase_price)</span>
                    </div>
                    <hr class="my-2">
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Margin / unit</span>
                        <span class="fw-semibold text-success">@rupiah($product->margin)</span>
                    </div>
                @endrole
            </div>
        </div>
    </div>
</div>
@endsection
