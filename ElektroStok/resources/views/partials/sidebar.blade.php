<aside class="sidebar" id="sidebar">
    <a href="{{ route('dashboard') }}" class="sidebar-brand">
        <span class="brand-icon"><i class="bi bi-lightning-charge-fill"></i></span>
        <span>{{ config('app.name') }}</span>
    </a>

    <nav class="sidebar-nav">
        <div class="nav-section">Menu Utama</div>
        <a href="{{ route('dashboard') }}" class="nav-link-item {{ request()->routeIs('dashboard') ? 'active' : '' }}">
            <i class="bi bi-speedometer2"></i> Dashboard
        </a>

        @role('admin', 'kasir')
            <div class="nav-section">Transaksi</div>
            <a href="{{ route('sales.create') }}" class="nav-link-item {{ request()->routeIs('sales.create') ? 'active' : '' }}">
                <i class="bi bi-cart-plus"></i> Penjualan Baru (Kasir)
            </a>
            <a href="{{ route('sales.index') }}" class="nav-link-item {{ request()->routeIs('sales.index', 'sales.show') ? 'active' : '' }}">
                <i class="bi bi-receipt"></i> Riwayat Penjualan
            </a>
        @endrole
        @role('admin', 'gudang')
            @role('gudang')
                <div class="nav-section">Transaksi</div>
            @endrole
            <a href="{{ route('purchases.index') }}" class="nav-link-item {{ request()->routeIs('purchases.*') ? 'active' : '' }}">
                <i class="bi bi-bag-check"></i> Pembelian
            </a>

            <div class="nav-section">Inventori</div>
            <a href="{{ route('stock.index') }}" class="nav-link-item {{ request()->routeIs('stock.index', 'stock.adjust', 'stock.adjust.store') ? 'active' : '' }}">
                <i class="bi bi-stack"></i> Ringkasan Stok
            </a>
            <a href="{{ route('stock.movements') }}" class="nav-link-item {{ request()->routeIs('stock.movements') ? 'active' : '' }}">
                <i class="bi bi-journal-text"></i> Kartu Stok
            </a>
        @endrole

        @role('admin', 'gudang')
            <div class="nav-section">Laporan</div>
            @role('admin')
                <a href="{{ route('reports.sales') }}" class="nav-link-item {{ request()->routeIs('reports.sales', 'reports.sales.export') ? 'active' : '' }}">
                    <i class="bi bi-bar-chart-line"></i> Laporan Penjualan
                </a>
            @endrole
            <a href="{{ route('reports.purchases') }}" class="nav-link-item {{ request()->routeIs('reports.purchases', 'reports.purchases.export') ? 'active' : '' }}">
                <i class="bi bi-clipboard-data"></i> Laporan Pembelian
            </a>
            <a href="{{ route('reports.stock') }}" class="nav-link-item {{ request()->routeIs('reports.stock', 'reports.stock.export') ? 'active' : '' }}">
                <i class="bi bi-file-earmark-bar-graph"></i> Laporan Stok
            </a>
        @endrole

        <div class="nav-section">Data Master</div>
        <a href="{{ route('products.index') }}" class="nav-link-item {{ request()->routeIs('products.*') ? 'active' : '' }}">
            <i class="bi bi-box-seam"></i> Produk
        </a>
        @role('admin', 'gudang')
            <a href="{{ route('categories.index') }}" class="nav-link-item {{ request()->routeIs('categories.*') ? 'active' : '' }}">
                <i class="bi bi-tags"></i> Kategori
            </a>
            <a href="{{ route('suppliers.index') }}" class="nav-link-item {{ request()->routeIs('suppliers.*') ? 'active' : '' }}">
                <i class="bi bi-truck"></i> Supplier
            </a>
        @endrole
        @role('admin', 'kasir')
            <a href="{{ route('customers.index') }}" class="nav-link-item {{ request()->routeIs('customers.*') ? 'active' : '' }}">
                <i class="bi bi-people"></i> Pelanggan
            </a>
        @endrole

        @role('admin')
            <div class="nav-section">Administrasi</div>
            <a href="{{ route('users.index') }}" class="nav-link-item {{ request()->routeIs('users.*') ? 'active' : '' }}">
                <i class="bi bi-person-gear"></i> Pengguna
            </a>
        @endrole

        <div class="nav-section">Akun</div>
        <a href="{{ route('profile.edit') }}" class="nav-link-item {{ request()->routeIs('profile.*') ? 'active' : '' }}">
            <i class="bi bi-person-circle"></i> Profil Saya
        </a>
    </nav>

    <div class="sidebar-footer">
        <span class="avatar">{{ auth()->user()->initial }}</span>
        <div class="lh-sm">
            <div class="text-white fw-semibold">{{ \Illuminate\Support\Str::limit(auth()->user()->name, 20) }}</div>
            <div>{{ auth()->user()->role_label }}</div>
        </div>
    </div>
</aside>
