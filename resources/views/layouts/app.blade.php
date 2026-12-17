<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>@yield('title', config('pos.store_name', 'SmartCash POS'))</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<div class="shell">
    @auth
        <aside class="sidebar" id="app-sidebar">
            <div class="sidebar-head">
                <a class="brand" href="{{ route('dashboard') }}">
                    <span class="brand-icon">S</span>
                    <span>{{ config('pos.store_name', 'SmartCash') }}<small>POINT OF SALE</small></span>
                </a>
                <button type="button" class="menu-toggle" id="menu-toggle" aria-label="Buka menu">☰</button>
            </div>

            <p class="nav-label">MENU UTAMA</p>
            <nav class="sidebar-nav">
                <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'active' : '' }}">▦ Dashboard</a>
                <a href="{{ route('sales.create') }}" class="{{ request()->routeIs('sales.create') ? 'active' : '' }}">▣ Kasir / POS</a>
                <a href="{{ route('sales.index') }}" class="{{ request()->routeIs('sales.index', 'sales.show') ? 'active' : '' }}">🧾 Riwayat Transaksi</a>
                <a href="{{ route('products.index') }}" class="{{ request()->routeIs('products.index', 'products.create', 'products.edit', 'products.show') ? 'active' : '' }}">▤ Produk</a>
                @if(auth()->user()->role === 'admin')
                    <a href="{{ route('products.movements') }}" class="{{ request()->routeIs('products.movements') ? 'active' : '' }}">⇅ Mutasi Stok</a>
                    <a href="{{ route('categories.index') }}" class="{{ request()->routeIs('categories.*') ? 'active' : '' }}">▧ Kategori</a>
                @endif
                <a href="{{ route('members.index') }}" class="{{ request()->routeIs('members.*') ? 'active' : '' }}">♙ Member</a>
                @if(auth()->user()->role === 'admin')
                    <a href="{{ route('promos.index') }}" class="{{ request()->routeIs('promos.*') ? 'active' : '' }}">🏷 Promo</a>
                @endif
                <a href="{{ route('reports.index') }}" class="{{ request()->routeIs('reports.*') ? 'active' : '' }}">▥ Laporan</a>
                @if(auth()->user()->role === 'admin')
                    <a href="{{ route('users.index') }}" class="{{ request()->routeIs('users.*') ? 'active' : '' }}">♧ Pengguna</a>
                    <a href="{{ route('settings.edit') }}" class="{{ request()->routeIs('settings.*') ? 'active' : '' }}">⚙ Pengaturan Toko</a>
                @endif
                <a href="{{ route('profile.edit') }}" class="{{ request()->routeIs('profile.*') ? 'active' : '' }}">◉ Profil Saya</a>
            </nav>

            <div class="sidebar-bottom">
                <div class="user-mini">
                    <b>{{ auth()->user()->name }}</b>
                    <small>{{ auth()->user()->role === 'admin' ? 'Administrator' : 'Kasir / User' }}</small>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="logout" type="submit">Keluar ↗</button>
                </form>
            </div>
        </aside>
    @endauth

    <main class="main @guest guest-main @endguest">
        @auth
            <header class="topbar">
                <div><span class="muted">SmartCash /</span> @yield('crumb', 'Dashboard')</div>
                <div class="top-user">
                    <span class="role-badge">{{ auth()->user()->role === 'admin' ? 'Admin' : 'Kasir' }}</span>
                    <span>● {{ auth()->user()->name }}</span>
                </div>
            </header>
        @endauth

        <section class="content">
            @if(session('success'))
                <div class="alert success">{{ session('success') }}</div>
            @endif
            @if($errors->any())
                <div class="alert error">
                    @foreach($errors->all() as $e)
                        <div>{{ $e }}</div>
                    @endforeach
                </div>
            @endif
            @yield('content')
        </section>
    </main>
</div>

<script>
document.getElementById('menu-toggle')?.addEventListener('click', function () {
    document.getElementById('app-sidebar')?.classList.toggle('open');
});
document.querySelectorAll('[data-toggle-password]').forEach(function (btn) {
    btn.addEventListener('click', function () {
        const input = btn.closest('.password-wrap')?.querySelector('input');
        if (!input) return;
        const isPwd = input.type === 'password';
        input.type = isPwd ? 'text' : 'password';
        btn.textContent = isPwd ? 'Sembunyikan' : 'Lihat';
    });
});
</script>
</body>
</html>
