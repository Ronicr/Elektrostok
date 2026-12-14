@extends('layouts.app')

@section('title', 'Pembelian '.$purchase->reference_no)

@section('content')
<div class="page-header no-print">
    <div>
        <h1 class="page-title">Detail Pembelian</h1>
        <p class="page-subtitle">{{ $purchase->reference_no }}</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('purchases.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i> Kembali</a>
        <a href="{{ route('purchases.create') }}" class="btn btn-outline-primary"><i class="bi bi-plus-lg me-1"></i> Pembelian Baru</a>
        <button type="button" class="btn btn-primary" onclick="window.print()"><i class="bi bi-printer me-1"></i> Cetak</button>
    </div>
</div>

<div class="card invoice-card">
    <div class="card-body p-4">
        <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-4">
            <div>
                <div class="fs-4 fw-bold text-primary"><i class="bi bi-lightning-charge-fill me-1"></i>{{ config('app.name') }}</div>
                <div class="small text-muted">Bukti Pembelian / Barang Masuk</div>
            </div>
            <div class="text-end">
                <div class="invoice-title fw-bold fs-5">PEMBELIAN</div>
                <div class="fw-semibold">{{ $purchase->reference_no }}</div>
            </div>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-sm-6">
                <dl class="row mb-0 small">
                    <dt class="col-5">Tanggal</dt>
                    <dd class="col-7">{{ $purchase->purchase_date->translatedFormat('d F Y') }}</dd>
                    <dt class="col-5">Dicatat oleh</dt>
                    <dd class="col-7">{{ $purchase->user?->name ?? '-' }}</dd>
                    @if ($purchase->notes)
                        <dt class="col-5">Catatan</dt>
                        <dd class="col-7">{{ $purchase->notes }}</dd>
                    @endif
                </dl>
            </div>
            <div class="col-sm-6">
                <dl class="row mb-0 small">
                    <dt class="col-5">Supplier</dt>
                    <dd class="col-7">{{ $purchase->supplier?->name ?? '-' }}</dd>
                    @if ($purchase->supplier?->contact_person)
                        <dt class="col-5">Kontak</dt>
                        <dd class="col-7">{{ $purchase->supplier->contact_person }}</dd>
                    @endif
                    @if ($purchase->supplier?->phone)
                        <dt class="col-5">Telepon</dt>
                        <dd class="col-7">{{ $purchase->supplier->phone }}</dd>
                    @endif
                </dl>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-sm align-middle">
                <thead>
                    <tr>
                        <th style="width:40px">No</th>
                        <th>Produk</th>
                        <th class="text-end">Harga Beli</th>
                        <th class="text-center">Jumlah</th>
                        <th class="text-end">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($purchase->items as $item)
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td>
                                <a href="{{ route('products.show', $item->product) }}" class="text-decoration-none">{{ $item->product->name }}</a>
                                <div class="small text-muted">{{ $item->product->sku }}</div>
                            </td>
                            <td class="text-end">@rupiah($item->purchase_price)</td>
                            <td class="text-center">{{ $item->quantity }}</td>
                            <td class="text-end">@rupiah($item->subtotal)</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <th colspan="4" class="text-end fs-6">Total Pembelian</th>
                        <th class="text-end fs-6">@rupiah($purchase->total)</th>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>
@endsection
