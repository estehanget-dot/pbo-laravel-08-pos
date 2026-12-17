@extends('layouts.app')
@section('title', 'Laporan Penjualan')
@section('crumb', 'Laporan')

@section('content')
<div class="page-heading">
    <div>
        <span class="eyebrow">ANALISIS PENJUALAN</span>
        <h1>Laporan Penjualan</h1>
        <p>Rekapitulasi omzet, diskon, metode pembayaran, dan produk terlaris.</p>
    </div>
    <div class="heading-actions no-print">
        <button class="btn dark" type="button" onclick="window.print()">Cetak Laporan</button>
        <a class="btn primary" href="{{ route('reports.export', request()->query()) }}">Ekspor CSV</a>
    </div>
</div>

<form class="filters no-print" method="GET" action="{{ route('reports.index') }}">
    <label>Dari Tanggal
        <input type="date" name="from" value="{{ $from->format('Y-m-d') }}">
    </label>
    <label>Sampai Tanggal
        <input type="date" name="to" value="{{ $to->format('Y-m-d') }}">
    </label>
    <label>Metode Bayar
        <select name="payment_method">
            <option value="">Semua Metode</option>
            <option value="cash" @selected(request('payment_method') === 'cash')>Tunai</option>
            <option value="transfer" @selected(request('payment_method') === 'transfer')>Transfer</option>
            <option value="qris" @selected(request('payment_method') === 'qris')>QRIS</option>
        </select>
    </label>
    @if($isAdmin)
        <label>Kasir
            <select name="user_id">
                <option value="">Semua Kasir</option>
                @foreach($cashiers as $cashier)
                    <option value="{{ $cashier->id }}" @selected(request('user_id') == $cashier->id)>{{ $cashier->name }}</option>
                @endforeach
            </select>
        </label>
    @endif
    <label>Cari Invoice
        <input name="q" value="{{ request('q') }}" placeholder="Nomor invoice...">
    </label>
    <button class="btn dark" type="submit">Terapkan Filter</button>
    <a class="btn light" href="{{ route('reports.index') }}">Reset</a>
</form>

<div class="stats">
    <div class="stat">
        <span>Total Transaksi</span>
        <strong>{{ $summary['count'] }}</strong>
        <small>Periode {{ $from->format('d/m/Y') }} – {{ $to->format('d/m/Y') }}</small>
    </div>
    <div class="stat">
        <span>Omzet Kotor (Subtotal)</span>
        <strong>Rp {{ number_format($summary['gross_total'], 0, ',', '.') }}</strong>
        <small>Sebelum potongan diskon</small>
    </div>
    <div class="stat">
        <span>Total Diskon Diberikan</span>
        <strong>Rp {{ number_format($summary['discount_total'], 0, ',', '.') }}</strong>
        <small>Member, promo &amp; poin</small>
    </div>
    <div class="stat">
        <span>Penjualan Bersih</span>
        <strong class="green">Rp {{ number_format($summary['net_total'], 0, ',', '.') }}</strong>
        <small>Rata-rata: Rp {{ number_format($summary['average'], 0, ',', '.') }} / trx</small>
    </div>
</div>

@if(($summary['cogs_total'] ?? 0) > 0)
    <div class="panel" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;padding:16px 22px">
        <div>
            <b>Estimasi Laba Kotor Periode Ini</b>
            <p class="muted" style="margin:4px 0 0;font-size:12px">Dihitung dari Penjualan Bersih dikurangi total HPP / Harga Modal produk terjual.</p>
        </div>
        <div style="text-align:right">
            <span class="muted" style="font-size:12px;display:block">HPP: Rp {{ number_format($summary['cogs_total'], 0, ',', '.') }}</span>
            <strong style="font:800 20px Manrope;color:var(--green)">Rp {{ number_format($summary['gross_profit'], 0, ',', '.') }}</strong>
        </div>
    </div>
@endif

<div class="grid-2">
    <div class="panel">
        <div class="panel-head">
            <div>
                <h2>Rekap Metode Pembayaran</h2>
                <p>Distribusi pembayaran pada periode terpilih</p>
            </div>
        </div>
        <div class="method-list">
            @foreach(['cash' => 'Tunai', 'transfer' => 'Transfer', 'qris' => 'QRIS'] as $key => $label)
                @php($row = $summary['payment_breakdown']->get($key))
                <div class="method-card">
                    <span>{{ $label }}</span>
                    <strong>Rp {{ number_format($row->total_amount ?? 0, 0, ',', '.') }}</strong>
                    <small class="muted">{{ $row->total_count ?? 0 }} transaksi</small>
                </div>
            @endforeach
        </div>
    </div>

    <div class="panel">
        <div class="panel-head">
            <div>
                <h2>Produk Terlaris</h2>
                <p>5 produk dengan penjualan tertinggi</p>
            </div>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Produk</th>
                        <th>Qty</th>
                        <th>Omzet</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($summary['top_products'] as $item)
                        <tr>
                            <td><b>{{ $item->product->name ?? '-' }}</b></td>
                            <td>{{ $item->total_qty }}</td>
                            <td>Rp {{ number_format($item->total_revenue, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="empty">Belum ada data penjualan.</td>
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
            <h2>Detail Transaksi</h2>
            <p>Daftar transaksi sesuai filter aktif</p>
        </div>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Invoice</th>
                    <th>Tanggal</th>
                    <th>Kasir</th>
                    <th>Member</th>
                    <th>Metode</th>
                    <th>Subtotal</th>
                    <th>Diskon</th>
                    <th>Total</th>
                </tr>
            </thead>
            <tbody>
                @forelse($sales as $s)
                    <tr>
                        <td><a href="{{ route('sales.show', $s) }}"><b>{{ $s->invoice }}</b></a></td>
                        <td>{{ $s->created_at->format('d/m/Y H:i') }}</td>
                        <td>{{ $s->user->name ?? '-' }}</td>
                        <td>{{ $s->member?->name ?? 'Umum' }}</td>
                        <td>{{ strtoupper($s->payment_method) }}</td>
                        <td>Rp {{ number_format($s->subtotal, 0, ',', '.') }}</td>
                        <td>Rp {{ number_format($s->discount, 0, ',', '.') }}</td>
                        <td><b>Rp {{ number_format($s->total, 0, ',', '.') }}</b></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="empty">Tidak ada transaksi pada periode ini.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="pagination">{{ $sales->links() }}</div>
</div>
@endsection
