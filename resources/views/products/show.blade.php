@extends('layouts.app')
@section('title', 'Detail Produk - ' . $product->name)
@section('crumb', 'Produk / Detail')

@section('content')
<div class="page-heading">
    <div>
        <span class="eyebrow">DETAIL INVENTARIS</span>
        <h1>{{ $product->name }}</h1>
        <p>SKU: <b>{{ $product->sku }}</b> · Kategori: {{ $product->category->name ?? '-' }}</p>
    </div>
    <div class="heading-actions">
        <a class="btn light" href="{{ route('products.index') }}">← Kembali</a>
        @if(auth()->user()->role === 'admin')
            <a class="btn primary" href="{{ route('products.edit', $product) }}">Edit Produk</a>
        @endif
    </div>
</div>

<div class="stats">
    <div class="stat">
        <span>Harga Jual</span>
        <strong>Rp {{ number_format($product->price, 0, ',', '.') }}</strong>
        <small>Harga tampil di kasir</small>
    </div>
    <div class="stat">
        <span>Harga Modal (HPP)</span>
        <strong>Rp {{ number_format($product->cost_price, 0, ',', '.') }}</strong>
        <small class="green">Margin: Rp {{ number_format($product->estimatedMargin(), 0, ',', '.') }} / item</small>
    </div>
    <div class="stat">
        <span>Stok Saat Ini</span>
        <strong>{{ $product->stock }}</strong>
        <small>{{ $product->isLowStock() ? 'Perlu segera restok' : 'Stok dalam kondisi aman' }}</small>
    </div>
    <div class="stat">
        <span>Status Katalog</span>
        <strong>{{ $product->is_active ? 'Aktif' : 'Nonaktif' }}</strong>
        <small>{{ $product->is_active ? 'Tampil di layar kasir' : 'Disembunyikan dari kasir' }}</small>
    </div>
</div>

@if($product->description)
    <div class="panel">
        <h2>Deskripsi Produk</h2>
        <p class="muted" style="margin:6px 0 0">{{ $product->description }}</p>
    </div>
@endif

@if(auth()->user()->role === 'admin')
    <div class="panel">
        <div class="panel-head">
            <div>
                <h2>Penyesuaian Stok Cepat</h2>
                <p>Catat penambahan barang masuk atau koreksi stok opname</p>
            </div>
        </div>
        <form method="POST" action="{{ route('products.stock', $product) }}" class="filters" style="margin-bottom:0">
            @csrf
            <label>Jumlah (+ tambah / - kurang)
                <input type="number" name="adjustment" placeholder="contoh: 10 atau -2" required>
            </label>
            <label style="flex:1;min-width:220px">Catatan / Alasan
                <input type="text" name="notes" placeholder="misal: Restok supplier, stok opname..." maxlength="255">
            </label>
            <button class="btn primary" type="submit">Simpan Mutasi Stok</button>
        </form>
    </div>
@endif

<div class="panel">
    <div class="panel-head">
        <div>
            <h2>Riwayat Mutasi Stok</h2>
            <p>Catatan perubahan stok masuk, penjualan, pembatalan, dan penyesuaian</p>
        </div>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Waktu</th>
                    <th>Jenis</th>
                    <th>Perubahan</th>
                    <th>Stok Sebelum → Sesudah</th>
                    <th>Referensi</th>
                    <th>Petugas</th>
                    <th>Catatan</th>
                </tr>
            </thead>
            <tbody>
                @forelse($movements as $m)
                    <tr>
                        <td>{{ $m->created_at->format('d/m/Y H:i') }}</td>
                        <td><span class="pill {{ $m->quantity_change >= 0 ? 'info' : 'warn' }}">{{ $m->typeLabel() }}</span></td>
                        <td><b>{{ $m->quantity_change > 0 ? '+' . $m->quantity_change : $m->quantity_change }}</b></td>
                        <td>{{ $m->stock_before }} → <b>{{ $m->stock_after }}</b></td>
                        <td>{{ $m->reference ?: '-' }}</td>
                        <td>{{ $m->user->name ?? 'Sistem' }}</td>
                        <td>{{ $m->notes ?: '-' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="empty">Belum ada riwayat mutasi stok untuk produk ini.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="pagination">{{ $movements->links() }}</div>
</div>
@endsection
