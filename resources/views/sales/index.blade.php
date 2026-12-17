@extends('layouts.app')
@section('title', 'Riwayat Transaksi')
@section('crumb', 'Riwayat Transaksi')

@section('content')
<div class="page-heading">
    <div>
        <span class="eyebrow">PENJUALAN</span>
        <h1>Riwayat Transaksi</h1>
        <p>Daftar transaksi yang telah selesai dan struk pembayaran.</p>
    </div>
    <a class="btn primary" href="{{ route('sales.create') }}">＋ Transaksi Baru</a>
</div>

<form class="filters" method="GET" action="{{ route('sales.index') }}">
    <label>Cari Invoice
        <input name="q" value="{{ request('q') }}" placeholder="Nomor invoice...">
    </label>
    <label>Metode Bayar
        <select name="payment_method">
            <option value="">Semua Metode</option>
            <option value="cash" @selected(request('payment_method') === 'cash')>Tunai</option>
            <option value="transfer" @selected(request('payment_method') === 'transfer')>Transfer</option>
            <option value="qris" @selected(request('payment_method') === 'qris')>QRIS</option>
        </select>
    </label>
    <label>Status
        <select name="status">
            <option value="">Semua Status</option>
            <option value="completed" @selected(request('status') === 'completed')>Selesai</option>
            <option value="voided" @selected(request('status') === 'voided')>Dibatalkan</option>
        </select>
    </label>
    <button class="btn dark" type="submit">Filter</button>
    <a class="btn light" href="{{ route('sales.index') }}">Reset</a>
</form>

<div class="panel">
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Invoice</th>
                    <th>Tanggal</th>
                    <th>Kasir</th>
                    <th>Member</th>
                    <th>Metode</th>
                    <th>Diskon</th>
                    <th>Total</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($sales as $sale)
                    <tr>
                        <td><b>{{ $sale->invoice }}</b></td>
                        <td>{{ $sale->created_at->format('d/m/Y H:i') }}</td>
                        <td>{{ $sale->user->name ?? '-' }}</td>
                        <td>{{ $sale->member?->name ?? 'Umum' }}</td>
                        <td><span class="pill info">{{ strtoupper($sale->payment_method) }}</span></td>
                        <td>Rp {{ number_format($sale->discount, 0, ',', '.') }}</td>
                        <td><b>Rp {{ number_format($sale->total, 0, ',', '.') }}</b></td>
                        <td>
                            <span class="pill {{ $sale->isVoided() ? 'danger' : '' }}">
                                {{ $sale->isVoided() ? 'Dibatalkan' : 'Selesai' }}
                            </span>
                        </td>
                        <td><a href="{{ route('sales.show', $sale) }}">Lihat Struk</a></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="empty">Belum ada transaksi tercatat.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="pagination">{{ $sales->links() }}</div>
</div>
@endsection
