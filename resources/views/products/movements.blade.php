@extends('layouts.app')
@section('title', 'Mutasi Stok')
@section('crumb', 'Inventaris / Mutasi Stok')

@section('content')
<div class="page-heading">
    <div>
        <span class="eyebrow">AUDIT INVENTARIS</span>
        <h1>Riwayat Mutasi Stok</h1>
        <p>Pantau seluruh pergerakan stok dari restok, penjualan kasir, void, dan stok opname.</p>
    </div>
    <a class="btn light" href="{{ route('products.index') }}">← Kembali ke Produk</a>
</div>

<form class="filters" method="GET" action="{{ route('products.movements') }}">
    <label>Cari Produk / Referensi
        <input name="q" value="{{ request('q') }}" placeholder="Nama produk, SKU, invoice...">
    </label>
    <label>Jenis Mutasi
        <select name="type">
            <option value="">Semua Jenis</option>
            <option value="restock" @selected(request('type') === 'restock')>Stok Masuk</option>
            <option value="sale" @selected(request('type') === 'sale')>Penjualan</option>
            <option value="void" @selected(request('type') === 'void')>Pembatalan (Void)</option>
            <option value="adjustment" @selected(request('type') === 'adjustment')>Penyesuaian</option>
        </select>
    </label>
    <button class="btn dark" type="submit">Filter</button>
    <a class="btn light" href="{{ route('products.movements') }}">Reset</a>
</form>

<div class="panel">
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Waktu</th>
                    <th>Produk</th>
                    <th>Jenis</th>
                    <th>Perubahan</th>
                    <th>Stok Akhir</th>
                    <th>Referensi</th>
                    <th>Petugas</th>
                    <th>Catatan</th>
                </tr>
            </thead>
            <tbody>
                @forelse($movements as $m)
                    <tr>
                        <td>{{ $m->created_at->format('d/m/Y H:i') }}</td>
                        <td>
                            @if($m->product)
                                <a href="{{ route('products.show', $m->product) }}"><b>{{ $m->product->name }}</b></a>
                                <br><small class="muted">{{ $m->product->sku }}</small>
                            @else
                                -
                            @endif
                        </td>
                        <td><span class="pill {{ $m->quantity_change >= 0 ? 'info' : 'warn' }}">{{ $m->typeLabel() }}</span></td>
                        <td><b>{{ $m->quantity_change > 0 ? '+' . $m->quantity_change : $m->quantity_change }}</b></td>
                        <td>{{ $m->stock_after }}</td>
                        <td>{{ $m->reference ?: '-' }}</td>
                        <td>{{ $m->user->name ?? 'Sistem' }}</td>
                        <td>{{ $m->notes ?: '-' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="empty">Belum ada riwayat mutasi stok.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="pagination">{{ $movements->links() }}</div>
</div>
@endsection
