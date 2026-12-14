@extends('layouts.app')

@section('title', 'Pembelian Baru')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Pembelian Baru</h1>
        <p class="page-subtitle">Catat barang masuk dari supplier. Stok bertambah dan harga beli produk diperbarui otomatis.</p>
    </div>
    <a href="{{ route('purchases.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i> Riwayat Pembelian</a>
</div>

<form method="POST" action="{{ route('purchases.store') }}" id="purchase-form" novalidate>
    @csrf

    <div class="row g-3">
        <div class="col-lg-4">
            <div class="card">
                <div class="card-header"><i class="bi bi-truck me-1"></i> Data Pembelian</div>
                <div class="card-body">
                    <x-form.select name="supplier_id" label="Supplier" :options="$suppliers" placeholder="-- Pilih supplier --" required />
                    <x-form.input name="purchase_date" type="date" label="Tanggal Pembelian" :value="now()->toDateString()" :max="now()->toDateString()" required />
                    <x-form.textarea name="notes" label="Catatan (opsional)" rows="3" />
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-box-seam me-1"></i> Barang yang Dibeli</span>
                    <button type="button" id="pur-add" class="btn btn-sm btn-outline-primary"><i class="bi bi-plus-lg me-1"></i> Tambah Baris</button>
                </div>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Produk</th>
                                <th style="width:110px">Jumlah</th>
                                <th style="width:170px">Harga Beli (Rp)</th>
                                <th class="text-end" style="width:150px">Subtotal</th>
                                <th style="width:44px"></th>
                            </tr>
                        </thead>
                        <tbody id="pur-rows"></tbody>
                    </table>
                </div>

                @if ($errors->has('items') || $errors->has('items.*'))
                    <div class="px-3 py-2">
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

                <div class="card-footer bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div>
                        <span class="text-muted">Total pembelian</span>
                        <span class="fs-5 fw-bold ms-2" id="pur-total">Rp 0</span>
                    </div>
                    <div id="pur-hint" class="small text-muted"></div>
                    <button type="submit" id="pur-submit" class="btn btn-primary" disabled>
                        <i class="bi bi-check2-circle me-1"></i> Simpan Pembelian
                    </button>
                </div>
            </div>
        </div>
    </div>
</form>

<script type="application/json" id="pur-data">@json($purchaseData)</script>
@endsection

@push('scripts')
<script src="{{ asset('assets/js/purchase.js') }}"></script>
@endpush
