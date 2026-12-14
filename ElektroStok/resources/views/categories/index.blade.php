@extends('layouts.app')

@section('title', 'Kategori')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Kategori Produk</h1>
        <p class="page-subtitle">Kelompokkan produk elektronik berdasarkan jenisnya.</p>
    </div>
    <a href="{{ route('categories.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i> Tambah Kategori</a>
</div>

<div class="card">
    <div class="card-body border-bottom">
        <form method="GET" action="{{ route('categories.index') }}" class="row g-2">
            <div class="col-md-6 col-lg-5">
                <div class="input-group">
                    <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                    <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="Cari nama kategori...">
                </div>
            </div>
            <div class="col-auto">
                <button class="btn btn-primary" type="submit">Cari</button>
                @if (request()->filled('q'))
                    <a href="{{ route('categories.index') }}" class="btn btn-outline-secondary">Reset</a>
                @endif
            </div>
        </form>
    </div>

    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th style="width:60px">No</th>
                    <th>Nama Kategori</th>
                    <th>Deskripsi</th>
                    <th class="text-center">Jumlah Produk</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($categories as $category)
                    <tr>
                        <td>{{ $categories->firstItem() + $loop->index }}</td>
                        <td class="fw-semibold">{{ $category->name }}</td>
                        <td class="text-muted">{{ $category->description ?: '-' }}</td>
                        <td class="text-center"><span class="badge text-bg-light border">{{ $category->products_count }}</span></td>
                        <td class="table-actions">
                            <a href="{{ route('categories.edit', $category) }}" class="btn btn-sm btn-outline-primary" title="Ubah"><i class="bi bi-pencil-square"></i></a>
                            <form method="POST" action="{{ route('categories.destroy', $category) }}" data-confirm="Hapus kategori ini?">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus"><i class="bi bi-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="empty-state"><i class="bi bi-inbox"></i>Belum ada data kategori.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="card-footer bg-white">
        @if ($categories->hasPages())
            {{ $categories->links() }}
        @else
            <span class="small text-muted">Total {{ $categories->total() }} data</span>
        @endif
    </div>
</div>
@endsection
