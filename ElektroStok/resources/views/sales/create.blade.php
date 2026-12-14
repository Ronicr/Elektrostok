@extends('layouts.app')

@section('title', 'Penjualan Baru')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Penjualan Baru</h1>
        <p class="page-subtitle">Cari barang, masukkan ke keranjang, lalu proses pembayaran.</p>
    </div>
    <a href="{{ route('sales.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i> Riwayat Penjualan</a>
</div>

<form method="POST" action="{{ route('sales.store') }}" id="pos-form" novalidate>
    @csrf

    <div class="row g-3">
        {{-- ============ Kiri: pencarian barang ============ --}}
        <div class="col-lg-7">
            <div class="card h-100">
                <div class="card-header"><i class="bi bi-search me-1"></i> 1. Pilih Barang</div>
                <div class="card-body">
                    <div class="input-group mb-3">
                        <span class="input-group-text bg-white"><i class="bi bi-upc-scan"></i></span>
                        <input type="text" id="pos-search" class="form-control" placeholder="Ketik nama / SKU / merek. Tekan Enter untuk menambah barang teratas." autocomplete="off" autofocus>
                    </div>
                    <div id="pos-results" class="pos-results"></div>
                </div>
            </div>
        </div>

        {{-- ============ Kanan: keranjang & pembayaran ============ --}}
        <div class="col-lg-5">
            <div class="card mb-3">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-cart3 me-1"></i> 2. Keranjang</span>
                    <span class="badge text-bg-secondary" id="pos-cart-count">0 barang</span>
                </div>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Barang</th>
                                <th class="text-center" style="width:130px">Jumlah</th>
                                <th class="text-end">Subtotal</th>
                                <th style="width:40px"></th>
                            </tr>
                        </thead>
                        <tbody id="pos-cart-body"></tbody>
                    </table>
                </div>
                <div id="pos-cart-empty" class="empty-state"><i class="bi bi-cart-x"></i>Keranjang masih kosong.</div>

                @if ($errors->has('items') || $errors->has('items.*'))
                    <div class="px-3 pb-3">
                        @foreach ($errors->get('items') as $message)
                            <div class="text-danger small">{{ $message }}</div>
                        @endforeach
                        @foreach ($errors->get('items.*') as $messages)
                            @foreach ($messages as $message)
                                <div class="text-danger small">{{ $message }}</div>
                            @endforeach
                        @endforeach
                    </div>
                @endif

                {{-- Input tersembunyi items[i][product_id] & items[i][quantity] dibuat oleh pos.js --}}
                <div id="pos-hidden"></div>
            </div>

            <div class="card">
                <div class="card-header"><i class="bi bi-wallet2 me-1"></i> 3. Pembayaran</div>
                <div class="card-body">
                    <x-form.select name="customer_id" label="Pelanggan" :options="$customers" placeholder="Pembeli umum (tanpa data pelanggan)" />

                    <div class="row g-2">
                        <div class="col-6">
                            <x-form.select name="payment_method" label="Metode Pembayaran" :options="$paymentMethods" value="tunai" required />
                        </div>
                        <div class="col-6">
                            <x-form.input name="discount" type="number" label="Diskon (Rp)" :value="0" min="0" step="1" inputmode="numeric" />
                        </div>
                    </div>

                    <div id="pos-paid-group">
                        <x-form.input name="paid_amount" type="number" label="Uang Diterima (Rp)" min="0" step="1" inputmode="numeric" required />
                        <button type="button" id="pos-exact" class="btn btn-sm btn-outline-secondary mb-3"><i class="bi bi-cash me-1"></i> Uang pas</button>
                    </div>

                    <x-form.input name="notes" label="Catatan (opsional)" maxlength="255" />

                    <div class="pos-summary">
                        <div><span>Subtotal</span><span id="pos-subtotal">Rp 0</span></div>
                        <div><span>Diskon</span><span id="pos-discount-view">Rp 0</span></div>
                        <div class="pos-total"><span>Total</span><span id="pos-total">Rp 0</span></div>
                        <div id="pos-change-row"><span id="pos-change-label">Kembalian</span><span id="pos-change">Rp 0</span></div>
                    </div>

                    <div id="pos-hint" class="small text-muted mb-2"></div>
                    <button type="submit" id="pos-submit" class="btn btn-primary btn-lg w-100" disabled>
                        <i class="bi bi-check2-circle me-1"></i> Simpan Penjualan
                    </button>
                </div>
            </div>
        </div>
    </div>
</form>

{{-- Data produk aktif untuk pencarian cepat (harga di sini hanya untuk tampilan; server selalu membaca harga dari database) --}}
<script type="application/json" id="pos-data">@json($posData)</script>
@endsection

@push('scripts')
<script src="{{ asset('assets/js/pos.js') }}"></script>
@endpush
