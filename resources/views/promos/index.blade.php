@extends('layouts.app')
@section('title', 'Promo')
@section('crumb', 'Promo')

@section('content')
<div class="page-heading">
    <div>
        <span class="eyebrow">PROGRAM DISKON</span>
        <h1>Manajemen Promo</h1>
        <p>Kelola kode promo dan batas maksimal potongan harga.</p>
    </div>
    <a class="btn primary" href="{{ route('promos.create') }}">＋ Tambah Promo</a>
</div>

<form class="filters" method="GET" action="{{ route('promos.index') }}">
    <label>Cari Promo
        <input name="q" value="{{ request('q') }}" placeholder="Kode atau nama promo...">
    </label>
    <label>Status
        <select name="status">
            <option value="">Semua Status</option>
            <option value="active" @selected(request('status') === 'active')>Aktif</option>
            <option value="inactive" @selected(request('status') === 'inactive')>Nonaktif</option>
        </select>
    </label>
    <button class="btn dark" type="submit">Filter</button>
    <a class="btn light" href="{{ route('promos.index') }}">Reset</a>
</form>

<div class="panel">
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Nama Promo</th>
                    <th>Diskon</th>
                    <th>Maks. Potongan</th>
                    <th>Min. Belanja</th>
                    <th>Periode</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($promos as $promo)
                    <tr>
                        <td><b>{{ $promo->code }}</b></td>
                        <td>{{ $promo->name }}</td>
                        <td>{{ rtrim(rtrim(number_format($promo->discount_percent, 2), '0'), '.') }}%</td>
                        <td>Rp {{ number_format($promo->max_discount, 0, ',', '.') }}</td>
                        <td>Rp {{ number_format($promo->min_purchase, 0, ',', '.') }}</td>
                        <td>
                            @if($promo->starts_at || $promo->ends_at)
                                {{ $promo->starts_at?->format('d/m/y') ?? '…' }} – {{ $promo->ends_at?->format('d/m/y') ?? '…' }}
                            @else
                                Tanpa batas
                            @endif
                        </td>
                        <td>
                            @php($statusLabel = $promo->status_label)
                            <span class="pill {{ $statusLabel === 'Aktif' ? '' : ($statusLabel === 'Terjadwal' ? 'warn' : 'danger') }}">
                                {{ $statusLabel }}
                            </span>
                        </td>
                        <td class="actions">
                            <a href="{{ route('promos.edit', $promo) }}">Edit</a>
                            <form method="POST" action="{{ route('promos.destroy', $promo) }}" onsubmit="return confirm('Hapus promo ini?')">
                                @csrf
                                @method('DELETE')
                                <button class="link-danger" type="submit">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="empty">Belum ada data promo.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="pagination">{{ $promos->links() }}</div>
</div>
@endsection
