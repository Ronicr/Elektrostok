@extends('layouts.app')

@section('title', 'Produk')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Data Produk</h1>
        <p class="page-subtitle">Daftar barang elektronik beserta harga dan stok terkini.</p>
    </div>
    @role('admin', 'gudang')
        <a href="{{ route('products.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i> Tambah Produk</a>
    @endrole
</div>

<div class="card">
    {{-- ============ Pencarian & filter ============ --}}
    <div class="card-body border-bottom">
        <form method="GET" action="{{ route('products.index') }}" class="row g-2">
            <div class="col-md-4">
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
            <div class="col-md-2">
                <select name="status" class="form-select">
                    <option value="">Semua status</option>
                    <option value="aktif" @selected(request('status') === 'aktif')>Aktif</option>
                    <option value="nonaktif" @selected(request('status') === 'nonaktif')>Nonaktif</option>
                </select>
            </div>
            <div class="col-md-1 d-grid">
                <button class="btn btn-primary" type="submit">Cari</button>
            </div>
            @if (request()->hasAny(['q', 'category_id', 'stock_status', 'status']))
                <div class="col-12">
                    <a href="{{ route('products.index') }}" class="small text-decoration-none"><i class="bi bi-x-circle me-1"></i>Hapus semua filter</a>
                </div>
            @endif
        </form>
    </div>

    {{-- ============ Tabel ============ --}}
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th style="width:50px">No</th>
                    <th>Produk</th>
                    <th>Kategori</th>
                    @role('admin', 'gudang')
                        <th class="text-end">Harga Beli</th>
                    @endrole
                    <th class="text-end">Harga Jual</th>
                    <th class="text-center">Stok</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($products as $product)
                    <tr>
                        <td>{{ $products->firstItem() + $loop->index }}</td>
                        <td>
                            <a href="{{ route('products.show', $product) }}" class="fw-semibold text-decoration-none">{{ $product->name }}</a>
                            <div class="small text-muted">{{ $product->sku }} @if ($product->brand)&middot; {{ $product->brand }}@endif</div>
                        </td>
                        <td>{{ $product->category->name }}</td>
                        @role('admin', 'gudang')
                            <td class="text-end text-muted">@rupiah($product->purchase_price)</td>
                        @endrole
                        <td class="text-end fw-semibold">@rupiah($product->selling_price)</td>
                        <td class="text-center">
                            <span class="badge {{ $product->stock_badge_class }}">{{ $product->stock }}</span>
                        </td>
                        <td>
                            @if ($product->is_active)
                                <span class="badge text-bg-success-subtle text-success-emphasis border border-success-subtle">Aktif</span>
                            @else
                                <span class="badge text-bg-secondary-subtle text-secondary-emphasis border border-secondary-subtle">Nonaktif</span>
                            @endif
                        </td>
                        <td class="table-actions">
                            <a href="{{ route('products.show', $product) }}" class="btn btn-sm btn-outline-secondary" title="Detail"><i class="bi bi-eye"></i></a>
                            @role('admin', 'gudang')
                                <a href="{{ route('products.edit', $product) }}" class="btn btn-sm btn-outline-primary" title="Ubah"><i class="bi bi-pencil-square"></i></a>
                                <form method="POST" action="{{ route('products.destroy', $product) }}" data-confirm="Hapus produk ini?">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus"><i class="bi bi-trash"></i></button>
                                </form>
                            @endrole
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="empty-state"><i class="bi bi-inbox"></i>Tidak ada produk yang cocok dengan pencarian.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="card-footer bg-white">
        @if ($products->hasPages())
            {{ $products->links() }}
        @else
            <span class="small text-muted">Total {{ $products->total() }} data</span>
        @endif
    </div>
</div>
@endsection
