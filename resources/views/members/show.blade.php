@extends('layouts.app')
@section('title', 'Detail Member - ' . $member->name)
@section('crumb', 'Member / Detail')

@section('content')
<div class="page-heading">
    <div>
        <span class="eyebrow">LOYALITAS PELANGGAN</span>
        <h1>{{ $member->name }}</h1>
        <p>{{ $member->phone }}{{ $member->email ? ' · ' . $member->email : '' }}</p>
    </div>
    <div class="heading-actions">
        <a class="btn light" href="{{ route('members.index') }}">← Kembali</a>
        <a class="btn primary" href="{{ route('members.edit', $member) }}">Edit Member</a>
    </div>
</div>

<div class="stats">
    <div class="stat">
        <span>Tier Loyalitas</span>
        <strong>{{ $member->tier }}</strong>
        <small>
            @if($tierProgress['next_tier'])
                Butuh {{ number_format($tierProgress['points_needed'], 0, ',', '.') }} poin ke {{ $tierProgress['next_tier'] }}
            @else
                Tier tertinggi tercapai
            @endif
        </small>
    </div>
    <div class="stat">
        <span>Saldo Poin</span>
        <strong class="green">{{ number_format($member->points, 0, ',', '.') }}</strong>
        <small>Nilai tukar: Rp {{ number_format($member->points * 100, 0, ',', '.') }}</small>
    </div>
    <div class="stat">
        <span>Total Transaksi</span>
        <strong>{{ $completedCount }}</strong>
        <small>Transaksi selesai</small>
    </div>
    <div class="stat">
        <span>Total Belanja</span>
        <strong>Rp {{ number_format($totalSpent, 0, ',', '.') }}</strong>
        <small>Akumulasi belanja member</small>
    </div>
</div>

<div class="panel">
    <div class="panel-head">
        <div>
            <h2>Riwayat Transaksi Member</h2>
            <p>Daftar pembelanjaan yang terkait dengan member ini</p>
        </div>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Invoice</th>
                    <th>Tanggal</th>
                    <th>Kasir</th>
                    <th>Metode</th>
                    <th>Poin (+/-)</th>
                    <th>Total</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($sales as $sale)
                    <tr>
                        <td><a href="{{ route('sales.show', $sale) }}"><b>{{ $sale->invoice }}</b></a></td>
                        <td>{{ $sale->created_at->format('d/m/Y H:i') }}</td>
                        <td>{{ $sale->user->name ?? '-' }}</td>
                        <td><span class="pill info">{{ strtoupper($sale->payment_method) }}</span></td>
                        <td>+{{ $sale->points_earned }} / -{{ $sale->points_redeemed }}</td>
                        <td><b>Rp {{ number_format($sale->total, 0, ',', '.') }}</b></td>
                        <td>
                            <span class="pill {{ $sale->isVoided() ? 'danger' : '' }}">
                                {{ $sale->isVoided() ? 'Dibatalkan' : 'Selesai' }}
                            </span>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="empty">Member ini belum memiliki transaksi.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="pagination">{{ $sales->links() }}</div>
</div>
@endsection
