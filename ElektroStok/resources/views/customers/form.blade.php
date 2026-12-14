@extends('layouts.app')

@section('title', $customer->exists ? 'Ubah Pelanggan' : 'Tambah Pelanggan')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">{{ $customer->exists ? 'Ubah Pelanggan' : 'Tambah Pelanggan' }}</h1>
        <p class="page-subtitle">Lengkapi data pelanggan.</p>
    </div>
    <a href="{{ route('customers.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i> Kembali</a>
</div>

<div class="card" style="max-width:820px">
    <div class="card-body">
        <form method="POST" action="{{ $customer->exists ? route('customers.update', $customer) : route('customers.store') }}" novalidate>
            @csrf
            @if ($customer->exists)
                @method('PUT')
            @endif

            <x-form.input name="name" label="Nama Pelanggan" :value="$customer->name" required />
            <div class="row">
                <div class="col-md-6"><x-form.input name="phone" label="Nomor Telepon" :value="$customer->phone" placeholder="mis. 081234567890" /></div>
                <div class="col-md-6"><x-form.input name="email" type="email" label="Email" :value="$customer->email" /></div>
            </div>
            <x-form.textarea name="address" label="Alamat" :value="$customer->address" rows="3" />

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i> Simpan</button>
                <a href="{{ route('customers.index') }}" class="btn btn-outline-secondary">Batal</a>
            </div>
        </form>
    </div>
</div>
@endsection
