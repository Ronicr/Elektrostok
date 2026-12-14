@extends('layouts.app')

@section('title', 'Kartu Stok')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Kartu Stok</h1>
        <p class="page-subtitle">
            @if ($product)
                Riwayat perubahan stok <strong>{{ $product->name }}</strong> ({{ $product->sku }}) &mdash; stok saat ini <strong>{{ $product->stock }}</strong> unit.
            @else
                Riwayat semua perubahan stok: saldo awal, pembelian, penjualan, pembatalan, dan penyesuaian.
            @endif
        </p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('stock.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i> Ringkasan Stok</a>
        <a href="{{ route('stock.adjust', $product ? ['product_id' => $product->id] : []) }}" class="btn btn-primary"><i class="bi bi-sliders me-1"></i> Penyesuaian Stok</a>
    </div>
</div>

<div class="card">
    <div class="card-body border-bottom">
        <form method="GET" action="{{ route('stock.movements') }}" class="row g-2">
            <div class="col-md-5">
                <select name="product_id" class="form-select">
                    <option value="">Semua produk</option>
                    @foreach ($products as $id => $label)
                        <option value="{{ $id }}" @selected((string) request('product_id') === (string) $id)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <select name="type" class="form-select">
                    <option value="">Semua jenis</option>
                    @foreach (\App\Models\StockMovement::TYPES as $code => $label)
                        <option value="{{ $code }}" @selected(request('type') === $code)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4"></div>
            <div class="col-md-3">
                <div class="input-group">
                    <span class="input-group-text bg-white">Dari</span>
                    <input type="date" name="start_date" value="{{ request('start_date') }}" class="form-control">
                </div>
            </div>
            <div class="col-md-3">
                <div class="input-group">
                    <span class="input-group-text bg-white">Sampai</span>
                    <input type="date" name="end_date" value="{{ request('end_date') }}" class="form-control">
                </div>
            </div>
            <div class="col-md-2 d-grid">
                <button class="btn btn-primary" type="submit">Terapkan</button>
            </div>
            @if (request()->hasAny(['product_id', 'type', 'start_date', 'end_date']))
                <div class="col-12">
                    <a href="{{ route('stock.movements') }}" class="small text-decoration-none"><i class="bi bi-x-circle me-1"></i>Hapus semua filter</a>
                </div>
            @endif
        </form>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Produk</th>
                    <th>Jenis</th>
                    <th>Referensi</th>
                    <th class="text-end">Masuk</th>
                    <th class="text-end">Keluar</th>
                    <th class="text-end">Stok Akhir</th>
                    <th>Petugas</th>
                    <th>Catatan</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($movements as $movement)
                    <tr>
                        <td class="text-nowrap">{{ $movement->created_at->format('d/m/Y H:i') }}</td>
                        <td>
                            <a href="{{ route('stock.movements', ['product_id' => $movement->product_id]) }}" class="fw-semibold text-decoration-none">{{ $movement->product->name }}</a>
                            <div class="small text-muted">{{ $movement->product->sku }}</div>
                        </td>
                        <td><span class="badge {{ $movement->type_badge_class }}">{{ $movement->type_label }}</span></td>
                        <td class="small">
                            @if ($movement->reference_no)
                                @if ($movement->reference_url && ($movement->reference_type === 'purchase' || auth()->user()->isAdmin()))
                                    <a href="{{ $movement->reference_url }}" class="text-decoration-none">{{ $movement->reference_no }}</a>
                                @else
                                    {{ $movement->reference_no }}
                                @endif
                            @else
                                <span class="text-muted">-</span>
                            @endif
                        </td>
                        <td class="text-end text-success fw-semibold">{{ $movement->quantity > 0 ? '+'.$movement->quantity : '' }}</td>
                        <td class="text-end text-danger fw-semibold">{{ $movement->quantity < 0 ? '-'.abs($movement->quantity) : '' }}</td>
                        <td class="text-end fw-semibold">{{ $movement->stock_after }}</td>
                        <td class="small">{{ $movement->user?->name ?? 'Sistem' }}</td>
                        <td class="small text-muted">{{ $movement->notes ?: '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="empty-state"><i class="bi bi-journal-x"></i>Belum ada riwayat stok yang cocok dengan filter.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="card-footer bg-white">
        @if ($movements->hasPages())
            {{ $movements->links() }}
        @else
            <span class="small text-muted">Total {{ $movements->total() }} catatan</span>
        @endif
    </div>
</div>
@endsection
