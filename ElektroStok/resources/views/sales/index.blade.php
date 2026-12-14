@extends('layouts.app')

@section('title', 'Penjualan')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Riwayat Penjualan</h1>
        <p class="page-subtitle">
            @role('kasir')
                Transaksi yang Anda layani.
            @else
                Seluruh transaksi penjualan dari semua kasir.
            @endrole
        </p>
    </div>
    <a href="{{ route('sales.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i> Penjualan Baru</a>
</div>

<div class="row g-3 mb-3">
    <div class="col-sm-6">
        <x-stat-card icon="bi-receipt" color="primary" label="Transaksi Selesai (sesuai filter)" :value="number_format((int) ($summary->trx_count ?? 0), 0, ',', '.')" />
    </div>
    <div class="col-sm-6">
        <x-stat-card icon="bi-cash-stack" color="success" label="Total Penjualan (sesuai filter)" :value="'Rp '.number_format((int) ($summary->revenue ?? 0), 0, ',', '.')" />
    </div>
</div>

<div class="card">
    {{-- ============ Pencarian & filter ============ --}}
    <div class="card-body border-bottom">
        <form method="GET" action="{{ route('sales.index') }}" class="row g-2">
            <div class="col-md-4">
                <div class="input-group">
                    <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                    <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="Cari no. invoice atau nama pelanggan...">
                </div>
            </div>
            <div class="col-md-2">
                <select name="status" class="form-select">
                    <option value="">Semua status</option>
                    <option value="completed" @selected(request('status') === 'completed')>Selesai</option>
                    <option value="cancelled" @selected(request('status') === 'cancelled')>Dibatalkan</option>
                </select>
            </div>
            <div class="col-md-3">
                <select name="payment_method" class="form-select">
                    <option value="">Semua metode bayar</option>
                    @foreach ($paymentMethods as $code => $label)
                        <option value="{{ $code }}" @selected(request('payment_method') === $code)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            @role('admin')
                <div class="col-md-3">
                    <select name="user_id" class="form-select">
                        <option value="">Semua kasir</option>
                        @foreach ($cashiers as $id => $name)
                            <option value="{{ $id }}" @selected((string) request('user_id') === (string) $id)>{{ $name }}</option>
                        @endforeach
                    </select>
                </div>
            @endrole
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
            @if (request()->hasAny(['q', 'status', 'payment_method', 'user_id', 'start_date', 'end_date']))
                <div class="col-12">
                    <a href="{{ route('sales.index') }}" class="small text-decoration-none"><i class="bi bi-x-circle me-1"></i>Hapus semua filter</a>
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
                    <th>Invoice</th>
                    <th>Tanggal</th>
                    <th>Pelanggan</th>
                    @role('admin')
                        <th>Kasir</th>
                    @endrole
                    <th>Pembayaran</th>
                    <th class="text-end">Total</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($sales as $sale)
                    <tr @class(['text-muted' => $sale->isCancelled()])>
                        <td>{{ $sales->firstItem() + $loop->index }}</td>
                        <td><a href="{{ route('sales.show', $sale) }}" class="fw-semibold text-decoration-none">{{ $sale->invoice_no }}</a></td>
                        <td>{{ $sale->sale_date->format('d/m/Y H:i') }}</td>
                        <td>{{ $sale->customer?->name ?? 'Pembeli umum' }}</td>
                        @role('admin')
                            <td>{{ $sale->user?->name ?? '-' }}</td>
                        @endrole
                        <td>{{ $sale->payment_label }}</td>
                        <td class="text-end fw-semibold">@rupiah($sale->total)</td>
                        <td><span class="badge {{ $sale->status_badge_class }}">{{ $sale->status_label }}</span></td>
                        <td class="table-actions">
                            <a href="{{ route('sales.show', $sale) }}" class="btn btn-sm btn-outline-secondary" title="Detail / cetak invoice"><i class="bi bi-eye"></i></a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="empty-state"><i class="bi bi-receipt"></i>Belum ada transaksi yang cocok dengan filter.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="card-footer bg-white">
        @if ($sales->hasPages())
            {{ $sales->links() }}
        @else
            <span class="small text-muted">Total {{ $sales->total() }} transaksi</span>
        @endif
    </div>
</div>
@endsection
