@extends('layouts.app')
@section('title', 'Dashboard - SmartCash')
@section('crumb', 'Dashboard')

@section('content')
<div class="page-heading">
    <div>
        <span class="eyebrow">RINGKASAN TOKO</span>
        <h1>Dashboard</h1>
        <p>Selamat datang, {{ auth()->user()->name }}. Berikut ringkasan aktivitas hari ini.</p>
    </div>
    <div class="heading-actions">
        <a class="btn primary" href="{{ route('sales.create') }}">＋ Transaksi Baru</a>
        <a class="btn light" href="{{ route('reports.index') }}">Lihat Laporan</a>
    </div>
</div>

<div class="stats">
    <div class="stat">
        <span>Penjualan Hari Ini</span>
        <strong>Rp {{ number_format($salesToday, 0, ',', '.') }}</strong>
        <small class="green">Diskon hari ini: Rp {{ number_format($discountToday, 0, ',', '.') }}</small>
    </div>
    <div class="stat">
        <span>Transaksi Hari Ini</span>
        <strong>{{ $transactions }}</strong>
        <small>Transaksi tercatat</small>
    </div>
    <div class="stat">
        <span>Total Produk</span>
        <strong>{{ $products }}</strong>
        <small>{{ $lowStockProducts->count() }} produk stok menipis</small>
    </div>
    <div class="stat">
        <span>Member & Promo Aktif</span>
        <strong>{{ $members }} / {{ $activePromos }}</strong>
        <small>Pelanggan & promo berjalan</small>
    </div>
</div>

<div class="grid-2">
    <div class="panel">
        <div class="panel-head">
            <div>
                <h2>Tren Penjualan 7 Hari</h2>
                <p>Omzet harian sepekan terakhir</p>
            </div>
        </div>
        <div class="chart-bars">
            @foreach($weeklyTrend as $day)
                <div class="bar-col">
                    <span>{{ $day['total'] > 0 ? number_format($day['total'] / 1000, 0) . 'k' : '0' }}</span>
                    <div class="bar-track">
                        <div class="bar-fill" style="height: {{ max(4, $day['percent']) }}%"></div>
                    </div>
                    <small>{{ $day['label'] }}</small>
                </div>
            @endforeach
        </div>
    </div>

    <div class="panel">
        <div class="panel-head">
            <div>
                <h2>Peringatan Stok Menipis</h2>
                <p>Produk aktif dengan stok &le; 5</p>
            </div>
            <a href="{{ route('products.index', ['stock_status' => 'low']) }}" class="text-link">Kelola stok →</a>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Produk</th>
                        <th>Kategori</th>
                        <th>Stok</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($lowStockProducts as $item)
                        <tr>
                            <td><b>{{ $item->name }}</b><br><small class="muted">{{ $item->sku }}</small></td>
                            <td>{{ $item->category->name ?? '-' }}</td>
                            <td><span class="pill {{ $item->stock === 0 ? 'danger' : 'warn' }}">{{ $item->stock }}</span></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="empty">Semua stok produk aman.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="panel">
    <div class="panel-head">
        <div>
            <h2>Transaksi Terbaru</h2>
            <p>Aktivitas penjualan terakhir</p>
        </div>
        <a href="{{ route('sales.index') }}" class="text-link">Semua transaksi →</a>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Invoice</th>
                    <th>Kasir</th>
                    <th>Member</th>
                    <th>Tanggal</th>
                    <th>Total</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($latest as $sale)
                    <tr>
                        <td><a href="{{ route('sales.show', $sale) }}"><b>{{ $sale->invoice }}</b></a></td>
                        <td>{{ $sale->user->name ?? '-' }}</td>
                        <td>{{ $sale->member?->name ?? 'Umum' }}</td>
                        <td>{{ $sale->created_at->format('d/m/Y H:i') }}</td>
                        <td><b>Rp {{ number_format($sale->total, 0, ',', '.') }}</b></td>
                        <td>
                            <span class="pill {{ $sale->isVoided() ? 'danger' : '' }}">
                                {{ $sale->isVoided() ? 'Dibatalkan' : 'Selesai' }}
                            </span>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="empty">Belum ada transaksi.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
