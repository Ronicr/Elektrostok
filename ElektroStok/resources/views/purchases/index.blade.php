@extends('layouts.app')

@section('title', 'Pembelian')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Pembelian Barang</h1>
        <p class="page-subtitle">Riwayat barang masuk dari supplier. Setiap pembelian otomatis menambah stok.</p>
    </div>
    <a href="{{ route('purchases.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i> Pembelian Baru</a>
</div>

<div class="row g-3 mb-3">
    <div class="col-sm-6">
        <x-stat-card icon="bi-bag-check" color="primary" label="Jumlah Pembelian (sesuai filter)" :value="number_format((int) ($summary->trx_count ?? 0), 0, ',', '.')" />
    </div>
    <div class="col-sm-6">
        <x-stat-card icon="bi-cash-coin" color="warning" label="Total Pengeluaran (sesuai filter)" :value="'Rp '.number_format((int) ($summary->spending ?? 0), 0, ',', '.')" />
    </div>
</div>

<div class="card">
    <div class="card-body border-bottom">
        <form method="GET" action="{{ route('purchases.index') }}" class="row g-2">
            <div class="col-md-4">
                <div class="input-group">
                    <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                    <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="Cari no. referensi atau supplier...">
                </div>
            </div>
            <div class="col-md-4">
                <select name="supplier_id" class="form-select">
                    <option value="">Semua supplier</option>
                    @foreach ($suppliers as $id => $name)
                        <option value="{{ $id }}" @selected((string) request('supplier_id') === (string) $id)>{{ $name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4"></div>
            <div class="col-md-4">
                <div class="input-group">
                    <span class="input-group-text bg-white">Dari</span>
                    <input type="date" name="start_date" value="{{ request('start_date') }}" class="form-control">
                </div>
            </div>
            <div class="col-md-4">
                <div class="input-group">
                    <span class="input-group-text bg-white">Sampai</span>
                    <input type="date" name="end_date" value="{{ request('end_date') }}" class="form-control">
                </div>
            </div>
            <div class="col-md-2 d-grid">
                <button class="btn btn-primary" type="submit">Terapkan</button>
            </div>
            @if (request()->hasAny(['q', 'supplier_id', 'start_date', 'end_date']))
                <div class="col-12">
                    <a href="{{ route('purchases.index') }}" class="small text-decoration-none"><i class="bi bi-x-circle me-1"></i>Hapus semua filter</a>
                </div>
            @endif
        </form>
    </div>

    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th style="width:50px">No</th>
                    <th>No. Referensi</th>
                    <th>Tanggal</th>
                    <th>Supplier</th>
                    <th>Petugas</th>
                    <th class="text-end">Total</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($purchases as $purchase)
                    <tr>
                        <td>{{ $purchases->firstItem() + $loop->index }}</td>
                        <td><a href="{{ route('purchases.show', $purchase) }}" class="fw-semibold text-decoration-none">{{ $purchase->reference_no }}</a></td>
                        <td>{{ $purchase->purchase_date->format('d/m/Y') }}</td>
                        <td>{{ $purchase->supplier?->name ?? '-' }}</td>
                        <td>{{ $purchase->user?->name ?? '-' }}</td>
                        <td class="text-end fw-semibold">@rupiah($purchase->total)</td>
                        <td class="table-actions">
                            <a href="{{ route('purchases.show', $purchase) }}" class="btn btn-sm btn-outline-secondary" title="Detail"><i class="bi bi-eye"></i></a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="empty-state"><i class="bi bi-bag"></i>Belum ada pembelian yang cocok dengan filter.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="card-footer bg-white">
        @if ($purchases->hasPages())
            {{ $purchases->links() }}
        @else
            <span class="small text-muted">Total {{ $purchases->total() }} pembelian</span>
        @endif
    </div>
</div>
@endsection
