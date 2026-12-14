@extends('layouts.app')

@section('title', 'Invoice '.$sale->invoice_no)

@section('content')
<div class="page-header no-print">
    <div>
        <h1 class="page-title">Detail Penjualan</h1>
        <p class="page-subtitle">{{ $sale->invoice_no }}</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('sales.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i> Kembali</a>
        <a href="{{ route('sales.create') }}" class="btn btn-outline-primary"><i class="bi bi-plus-lg me-1"></i> Penjualan Baru</a>
        <button type="button" class="btn btn-primary" onclick="window.print()"><i class="bi bi-printer me-1"></i> Cetak Invoice</button>
        @role('admin')
            @if (! $sale->isCancelled())
                <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#cancelModal"><i class="bi bi-x-octagon me-1"></i> Batalkan</button>
            @endif
        @endrole
    </div>
</div>

<div class="card invoice-card {{ $sale->isCancelled() ? 'invoice-cancelled' : '' }}">
    <div class="card-body p-4">
        {{-- ============ Kop invoice ============ --}}
        <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-4">
            <div>
                <div class="fs-4 fw-bold text-primary"><i class="bi bi-lightning-charge-fill me-1"></i>{{ config('app.name') }}</div>
                <div class="small text-muted">Toko Barang Elektronik &mdash; Palembang</div>
            </div>
            <div class="text-end">
                <div class="invoice-title fw-bold fs-5">INVOICE</div>
                <div class="fw-semibold">{{ $sale->invoice_no }}</div>
                <span class="badge {{ $sale->status_badge_class }}">{{ $sale->status_label }}</span>
            </div>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-sm-6">
                <dl class="row mb-0 small">
                    <dt class="col-5">Tanggal</dt>
                    <dd class="col-7">{{ $sale->sale_date->translatedFormat('d F Y, H:i') }} WIB</dd>
                    <dt class="col-5">Kasir</dt>
                    <dd class="col-7">{{ $sale->user?->name ?? '-' }}</dd>
                    <dt class="col-5">Pembayaran</dt>
                    <dd class="col-7">{{ $sale->payment_label }}</dd>
                </dl>
            </div>
            <div class="col-sm-6">
                <dl class="row mb-0 small">
                    <dt class="col-5">Pelanggan</dt>
                    <dd class="col-7">{{ $sale->customer?->name ?? 'Pembeli umum' }}</dd>
                    @if ($sale->customer?->phone)
                        <dt class="col-5">Telepon</dt>
                        <dd class="col-7">{{ $sale->customer->phone }}</dd>
                    @endif
                    @if ($sale->notes)
                        <dt class="col-5">Catatan</dt>
                        <dd class="col-7">{{ $sale->notes }}</dd>
                    @endif
                </dl>
            </div>
        </div>

        {{-- ============ Rincian barang ============ --}}
        <div class="table-responsive">
            <table class="table table-sm align-middle">
                <thead>
                    <tr>
                        <th style="width:40px">No</th>
                        <th>Barang</th>
                        <th class="text-end">Harga</th>
                        <th class="text-center">Jml</th>
                        <th class="text-end">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($sale->items as $item)
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td>
                                {{ $item->product->name }}
                                <div class="small text-muted">{{ $item->product->sku }}</div>
                            </td>
                            <td class="text-end">@rupiah($item->price)</td>
                            <td class="text-center">{{ $item->quantity }}</td>
                            <td class="text-end">@rupiah($item->subtotal)</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="row justify-content-end">
            <div class="col-sm-6 col-lg-5">
                <dl class="row mb-0">
                    <dt class="col-6 fw-normal">Subtotal</dt>
                    <dd class="col-6 text-end">@rupiah($sale->subtotal)</dd>
                    <dt class="col-6 fw-normal">Diskon</dt>
                    <dd class="col-6 text-end">@rupiah($sale->discount)</dd>
                    <dt class="col-6 fs-5 border-top pt-2">Total</dt>
                    <dd class="col-6 fs-5 fw-bold text-end border-top pt-2">@rupiah($sale->total)</dd>
                    <dt class="col-6 fw-normal">Dibayar ({{ $sale->payment_label }})</dt>
                    <dd class="col-6 text-end">@rupiah($sale->paid_amount)</dd>
                    <dt class="col-6 fw-normal">Kembalian</dt>
                    <dd class="col-6 text-end">@rupiah($sale->change_amount)</dd>
                </dl>
            </div>
        </div>

        @if ($sale->isCancelled())
            <div class="alert alert-danger mt-4 mb-0">
                <strong>Transaksi dibatalkan</strong>
                oleh {{ $sale->canceller?->name ?? '-' }}
                pada {{ $sale->cancelled_at?->format('d/m/Y H:i') ?? '-' }}.
                <div class="small mt-1">Alasan: {{ $sale->cancel_reason }}</div>
            </div>
        @endif

        <div class="text-center small text-muted mt-4 pt-3 border-top">
            Terima kasih telah berbelanja di {{ config('app.name') }}. Simpan invoice ini sebagai bukti pembelian dan klaim garansi.
        </div>
    </div>
</div>

@role('admin')
    @if (! $sale->isCancelled())
        {{-- ============ Modal pembatalan (hanya Administrator) ============ --}}
        <div class="modal fade no-print" id="cancelModal" tabindex="-1" aria-labelledby="cancelModalLabel" aria-hidden="true">
            <div class="modal-dialog">
                <form method="POST" action="{{ route('sales.cancel', $sale) }}" class="modal-content">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title" id="cancelModalLabel">Batalkan Penjualan</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        <p>Stok semua barang pada <strong>{{ $sale->invoice_no }}</strong> akan dikembalikan dan transaksi ditandai <em>Dibatalkan</em>. Tindakan ini tidak dapat diurungkan.</p>
                        <x-form.textarea name="cancel_reason" label="Alasan pembatalan" rows="3" required />
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Tutup</button>
                        <button type="submit" class="btn btn-danger">Ya, Batalkan Penjualan</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
@endrole
@endsection

@if ($errors->has('cancel_reason'))
    @push('scripts')
    <script>
        // Validasi alasan gagal: buka kembali jendela pembatalan agar pesan kesalahan terlihat
        document.addEventListener('DOMContentLoaded', function () {
            var el = document.getElementById('cancelModal');
            if (el && window.bootstrap) { bootstrap.Modal.getOrCreateInstance(el).show(); }
        });
    </script>
    @endpush
@endif
