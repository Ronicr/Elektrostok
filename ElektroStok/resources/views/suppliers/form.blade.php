@extends('layouts.app')

@section('title', $supplier->exists ? 'Ubah Supplier' : 'Tambah Supplier')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">{{ $supplier->exists ? 'Ubah Supplier' : 'Tambah Supplier' }}</h1>
        <p class="page-subtitle">Lengkapi data pemasok barang.</p>
    </div>
    <a href="{{ route('suppliers.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i> Kembali</a>
</div>

<div class="card" style="max-width:820px">
    <div class="card-body">
        <form method="POST" action="{{ $supplier->exists ? route('suppliers.update', $supplier) : route('suppliers.store') }}" novalidate>
            @csrf
            @if ($supplier->exists)
                @method('PUT')
            @endif

            <x-form.input name="name" label="Nama Supplier" :value="$supplier->name" required />
            <div class="row">
                <div class="col-md-6"><x-form.input name="contact_person" label="Narahubung" :value="$supplier->contact_person" /></div>
                <div class="col-md-6"><x-form.input name="phone" label="Nomor Telepon" :value="$supplier->phone" placeholder="mis. 0711-555101" /></div>
            </div>
            <x-form.input name="email" type="email" label="Email" :value="$supplier->email" />
            <x-form.textarea name="address" label="Alamat" :value="$supplier->address" rows="3" />

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i> Simpan</button>
                <a href="{{ route('suppliers.index') }}" class="btn btn-outline-secondary">Batal</a>
            </div>
        </form>
    </div>
</div>
@endsection
