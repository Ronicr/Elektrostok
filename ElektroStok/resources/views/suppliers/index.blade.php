@extends('layouts.app')

@section('title', 'Supplier')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Supplier</h1>
        <p class="page-subtitle">Daftar pemasok barang elektronik.</p>
    </div>
    <a href="{{ route('suppliers.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i> Tambah Supplier</a>
</div>

<div class="card">
    <div class="card-body border-bottom">
        <form method="GET" action="{{ route('suppliers.index') }}" class="row g-2">
            <div class="col-md-6 col-lg-5">
                <div class="input-group">
                    <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                    <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="Cari nama, narahubung, atau telepon...">
                </div>
            </div>
            <div class="col-auto">
                <button class="btn btn-primary" type="submit">Cari</button>
                @if (request()->filled('q'))
                    <a href="{{ route('suppliers.index') }}" class="btn btn-outline-secondary">Reset</a>
                @endif
            </div>
        </form>
    </div>

    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th style="width:60px">No</th>
                    <th>Nama Supplier</th>
                    <th>Narahubung</th>
                    <th>Telepon</th>
                    <th>Email</th>
                    <th>Alamat</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($suppliers as $supplier)
                    <tr>
                        <td>{{ $suppliers->firstItem() + $loop->index }}</td>
                        <td class="fw-semibold">{{ $supplier->name }}</td>
                        <td>{{ $supplier->contact_person ?: '-' }}</td>
                        <td>{{ $supplier->phone ?: '-' }}</td>
                        <td>{{ $supplier->email ?: '-' }}</td>
                        <td class="text-muted">{{ \Illuminate\Support\Str::limit($supplier->address, 40) ?: '-' }}</td>
                        <td class="table-actions">
                            <a href="{{ route('suppliers.edit', $supplier) }}" class="btn btn-sm btn-outline-primary" title="Ubah"><i class="bi bi-pencil-square"></i></a>
                            <form method="POST" action="{{ route('suppliers.destroy', $supplier) }}" data-confirm="Hapus supplier ini?">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus"><i class="bi bi-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="empty-state"><i class="bi bi-inbox"></i>Belum ada data supplier.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="card-footer bg-white">
        @if ($suppliers->hasPages())
            {{ $suppliers->links() }}
        @else
            <span class="small text-muted">Total {{ $suppliers->total() }} data</span>
        @endif
    </div>
</div>
@endsection
