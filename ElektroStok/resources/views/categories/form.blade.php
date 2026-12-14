@extends('layouts.app')

@section('title', $category->exists ? 'Ubah Kategori' : 'Tambah Kategori')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">{{ $category->exists ? 'Ubah Kategori' : 'Tambah Kategori' }}</h1>
        <p class="page-subtitle">Isi data kategori produk di bawah ini.</p>
    </div>
    <a href="{{ route('categories.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i> Kembali</a>
</div>

<div class="card" style="max-width:720px">
    <div class="card-body">
        <form method="POST" action="{{ $category->exists ? route('categories.update', $category) : route('categories.store') }}" novalidate>
            @csrf
            @if ($category->exists)
                @method('PUT')
            @endif

            <x-form.input name="name" label="Nama Kategori" :value="$category->name" required />
            <x-form.textarea name="description" label="Deskripsi" :value="$category->description" rows="3" />

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i> Simpan</button>
                <a href="{{ route('categories.index') }}" class="btn btn-outline-secondary">Batal</a>
            </div>
        </form>
    </div>
</div>
@endsection
