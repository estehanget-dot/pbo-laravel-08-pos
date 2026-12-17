@extends('layouts.app')
@section('title', 'Produk')
@section('crumb', 'Produk')

@section('content')
<div class="page-heading">
    <div>
        <span class="eyebrow">INVENTARIS</span>
        <h1>Produk</h1>
        <p>Kelola daftar produk, harga, dan ketersediaan stok.</p>
    </div>
    @if(auth()->user()->role === 'admin')
        <div class="heading-actions">
            <a class="btn light" href="{{ route('products.movements') }}">⇅ Mutasi Stok</a>
            <a class="btn primary" href="{{ route('products.create') }}">＋ Tambah Produk</a>
        </div>
    @endif
</div>

<form class="filters" method="GET" action="{{ route('products.index') }}">
    <label>Cari Produk
        <input name="q" value="{{ request('q') }}" placeholder="Nama atau SKU produk...">
    </label>
    <label>Kategori
        <select name="category_id">
            <option value="">Semua Kategori</option>
            @foreach($categories as $c)
                <option value="{{ $c->id }}" @selected(request('category_id') == $c->id)>{{ $c->name }}</option>
            @endforeach
        </select>
    </label>
    <label>Kondisi Stok
        <select name="stock_status">
            <option value="">Semua Stok</option>
            <option value="available" @selected(request('stock_status') === 'available')>Aman (&gt; {{ $lowThreshold }})</option>
            <option value="low" @selected(request('stock_status') === 'low')>Menipis (1–{{ $lowThreshold }})</option>
            <option value="empty" @selected(request('stock_status') === 'empty')>Habis (0)</option>
        </select>
    </label>
    <label>Status
        <select name="status">
            <option value="">Semua Status</option>
            <option value="active" @selected(request('status') === 'active')>Aktif</option>
            <option value="inactive" @selected(request('status') === 'inactive')>Nonaktif</option>
        </select>
    </label>
    <button class="btn dark" type="submit">Filter</button>
    <a class="btn light" href="{{ route('products.index') }}">Reset</a>
</form>

<div class="panel">
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>SKU</th>
                    <th>Nama Produk</th>
                    <th>Kategori</th>
                    <th>Harga</th>
                    <th>Stok</th>
                    <th>Status</th>
                    @if(auth()->user()->role === 'admin')
                        <th>Aksi</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @forelse($products as $p)
                    <tr>
                        <td>{{ $p->sku }}</td>
                        <td><a href="{{ route('products.show', $p) }}"><b>{{ $p->name }}</b></a></td>
                        <td>{{ $p->category->name }}</td>
                        <td>
                            <b>Rp {{ number_format($p->price, 0, ',', '.') }}</b>
                            @if((float) $p->cost_price > 0)
                                <br><small class="muted">Modal: Rp {{ number_format($p->cost_price, 0, ',', '.') }}</small>
                            @endif
                        </td>
                        <td>
                            <span class="pill {{ $p->stock === 0 ? 'danger' : ($p->stock <= $lowThreshold ? 'warn' : '') }}">
                                {{ $p->stock }}
                            </span>
                        </td>
                        <td>
                            <span class="pill {{ $p->is_active ? '' : 'danger' }}">
                                {{ $p->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </td>
                        @if(auth()->user()->role === 'admin')
                            <td class="actions">
                                <form method="POST" action="{{ route('products.stock', $p) }}" class="stock-inline">
                                    @csrf
                                    <input type="number" name="adjustment" value="5" title="Tambah / kurangi stok (gunakan minus untuk mengurangi)" required>
                                    <button class="quick-btn" type="submit" title="Sesuaikan stok">± Stok</button>
                                </form>
                                <a href="{{ route('products.edit', $p) }}">Edit</a>
                                <form method="POST" action="{{ route('products.destroy', $p) }}" onsubmit="return confirm('Hapus produk ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="link-danger" type="submit">Hapus</button>
                                </form>
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ auth()->user()->role === 'admin' ? 7 : 6 }}" class="empty">Data produk belum tersedia.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="pagination">{{ $products->links() }}</div>
</div>
@endsection
