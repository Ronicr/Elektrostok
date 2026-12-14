@extends('layouts.app')

@section('title', 'Ringkasan Stok')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Ringkasan Stok</h1>
        <p class="page-subtitle">Posisi stok semua produk beserta nilai persediaan (stok &times; harga beli).</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('stock.movements') }}" class="btn btn-outline-secondary"><i class="bi bi-journal-text me-1"></i> Kartu Stok</a>
        <a href="{{ route('stock.adjust') }}" class="btn btn-primary"><i class="bi bi-sliders me-1"></i> Penyesuaian Stok</a>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-md-4">
        <x-stat-card icon="bi-box-seam" color="primary" label="Jumlah Produk (sesuai filter)" :value="number_format((int) ($summary->product_count ?? 0), 0, ',', '.')" />
    </div>
    <div class="col-md-4">
        <x-stat-card icon="bi-stack" color="info" label="Total Unit Stok" :value="number_format((int) ($summary->unit_total ?? 0), 0, ',', '.')" />
    </div>
    <div class="col-md-4">
        <x-stat-card icon="bi-cash-coin" color="success" label="Nilai Persediaan (HPP)" :value="'Rp '.number_format((int) ($summary->stock_value ?? 0), 0, ',', '.')" />
    </div>
</div>

<div class="card">
    <div class="card-body border-bottom">
        <form method="GET" action="{{ route('stock.index') }}" class="row g-2">
            <div class="col-md-5">
                <div class="input-group">
                    <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                    <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="Cari nama, SKU, atau merek...">
                </div>
            </div>
            <div class="col-md-3">
                <select name="category_id" class="form-select">
                    <option value="">Semua kategori</option>
                    @foreach ($categories as $id => $name)
                        <option value="{{ $id }}" @selected((string) request('category_id') === (string) $id)>{{ $name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <select name="stock_status" class="form-select">
                    <option value="">Semua stok</option>
                    <option value="aman" @selected(request('stock_status') === 'aman')>Aman</option>
                    <option value="menipis" @selected(request('stock_status') === 'menipis')>Menipis</option>
                    <option value="habis" @selected(request('stock_status') === 'habis')>Habis</option>
                </select>
            </div>
            <div class="col-md-2 d-grid">
                <button class="btn btn-primary" type="submit">Terapkan</button>
            </div>
            @if (request()->hasAny(['q', 'category_id', 'stock_status']))
                <div class="col-12">
                    <a href="{{ route('stock.index') }}" class="small text-decoration-none"><i class="bi bi-x-circle me-1"></i>Hapus semua filter</a>
                </div>
            @endif
        </form>
    </div>

    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th style="width:50px">No</th>
                    <th>Produk</th>
                    <th>Kategori</th>
                    <th class="text-center">Stok</th>
                    <th class="text-center">Minimum</th>
                    <th>Status</th>
                    <th class="text-end">Nilai Persediaan</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($products as $product)
                    <tr>
                        <td>{{ $products->firstItem() + $loop->index }}</td>
                        <td>
                            <a href="{{ route('products.show', $product) }}" class="fw-semibold text-decoration-none">{{ $product->name }}</a>
                            <div class="small text-muted">{{ $product->sku }}</div>
                        </td>
                        <td>{{ $product->category->name }}</td>
                        <td class="text-center fw-semibold">{{ $product->stock }}</td>
                        <td class="text-center text-muted">{{ $product->min_stock }}</td>
                        <td><span class="badge {{ $product->stock_badge_class }}">{{ ucfirst($product->stock_status) }}</span></td>
                        <td class="text-end">@rupiah($product->stock * $product->purchase_price)</td>
                        <td class="table-actions">
                            <a href="{{ route('stock.movements', ['product_id' => $product->id]) }}" class="btn btn-sm btn-outline-secondary" title="Kartu stok"><i class="bi bi-journal-text"></i></a>
                            <a href="{{ route('stock.adjust', ['product_id' => $product->id]) }}" class="btn btn-sm btn-outline-primary" title="Sesuaikan stok"><i class="bi bi-sliders"></i></a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="empty-state"><i class="bi bi-inbox"></i>Tidak ada produk yang cocok dengan filter.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="card-footer bg-white">
        @if ($products->hasPages())
            {{ $products->links() }}
        @else
            <span class="small text-muted">Total {{ $products->total() }} produk</span>
        @endif
    </div>
</div>
@endsection
