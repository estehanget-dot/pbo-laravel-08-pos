@extends('layouts.app')
@section('title', 'Member')
@section('crumb', 'Member')

@section('content')
<div class="page-heading">
    <div>
        <span class="eyebrow">LOYALITAS PELANGGAN</span>
        <h1>Data Member</h1>
        <p>Kelola pelanggan, tier loyalitas, dan poin reward.</p>
    </div>
    <a class="btn primary" href="{{ route('members.create') }}">＋ Tambah Member</a>
</div>

<form class="filters" method="GET" action="{{ route('members.index') }}">
    <label>Cari Member
        <input name="q" value="{{ request('q') }}" placeholder="Nama, telepon, atau email...">
    </label>
    <label>Tier Loyalitas
        <select name="tier">
            <option value="">Semua Tier</option>
            <option value="regular" @selected(request('tier') === 'regular')>Regular (&lt; 100 poin)</option>
            <option value="silver" @selected(request('tier') === 'silver')>Silver (100–499 poin)</option>
            <option value="gold" @selected(request('tier') === 'gold')>Gold (500–999 poin)</option>
            <option value="platinum" @selected(request('tier') === 'platinum')>Platinum (&ge; 1000 poin)</option>
        </select>
    </label>
    <button class="btn dark" type="submit">Filter</button>
    <a class="btn light" href="{{ route('members.index') }}">Reset</a>
</form>

<div class="panel">
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Nama</th>
                    <th>Telepon</th>
                    <th>Email</th>
                    <th>Tier</th>
                    <th>Poin</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($members as $m)
                    <tr>
                        <td><a href="{{ route('members.show', $m) }}"><b>{{ $m->name }}</b></a></td>
                        <td>{{ $m->phone }}</td>
                        <td>{{ $m->email ?: '-' }}</td>
                        <td><span class="pill info">{{ $m->tier }}</span></td>
                        <td><b>{{ number_format($m->points, 0, ',', '.') }}</b></td>
                        <td class="actions">
                            <a href="{{ route('members.show', $m) }}">Detail</a>
                            <a href="{{ route('members.edit', $m) }}">Edit</a>
                            @if(auth()->user()->role === 'admin')
                                <form method="POST" action="{{ route('members.destroy', $m) }}" onsubmit="return confirm('Hapus member ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="link-danger" type="submit">Hapus</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="empty">Belum ada member.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="pagination">{{ $members->links() }}</div>
</div>
@endsection
