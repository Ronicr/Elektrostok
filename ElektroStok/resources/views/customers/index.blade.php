@extends('layouts.app')

@section('title', 'Pelanggan')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Pelanggan</h1>
        <p class="page-subtitle">Data pelanggan toko. Pembeli umum tidak wajib didaftarkan.</p>
    </div>
    <a href="{{ route('customers.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i> Tambah Pelanggan</a>
</div>

<div class="card">
    <div class="card-body border-bottom">
        <form method="GET" action="{{ route('customers.index') }}" class="row g-2">
            <div class="col-md-6 col-lg-5">
                <div class="input-group">
                    <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                    <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="Cari nama, telepon, atau email...">
                </div>
            </div>
            <div class="col-auto">
                <button class="btn btn-primary" type="submit">Cari</button>
                @if (request()->filled('q'))
                    <a href="{{ route('customers.index') }}" class="btn btn-outline-secondary">Reset</a>
                @endif
            </div>
        </form>
    </div>

    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th style="width:60px">No</th>
                    <th>Nama Pelanggan</th>
                    <th>Telepon</th>
                    <th>Email</th>
                    <th>Alamat</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($customers as $customer)
                    <tr>
                        <td>{{ $customers->firstItem() + $loop->index }}</td>
                        <td class="fw-semibold">{{ $customer->name }}</td>
                        <td>{{ $customer->phone ?: '-' }}</td>
                        <td>{{ $customer->email ?: '-' }}</td>
                        <td class="text-muted">{{ \Illuminate\Support\Str::limit($customer->address, 45) ?: '-' }}</td>
                        <td class="table-actions">
                            <a href="{{ route('customers.edit', $customer) }}" class="btn btn-sm btn-outline-primary" title="Ubah"><i class="bi bi-pencil-square"></i></a>
                            <form method="POST" action="{{ route('customers.destroy', $customer) }}" data-confirm="Hapus pelanggan ini?">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus"><i class="bi bi-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="empty-state"><i class="bi bi-inbox"></i>Belum ada data pelanggan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="card-footer bg-white">
        @if ($customers->hasPages())
            {{ $customers->links() }}
        @else
            <span class="small text-muted">Total {{ $customers->total() }} data</span>
        @endif
    </div>
</div>
@endsection
