@extends('layouts.app')
@section('title', 'Pengguna')
@section('crumb', 'Pengguna')

@section('content')
<div class="page-heading">
    <div>
        <span class="eyebrow">HAK AKSES</span>
        <h1>Pengguna</h1>
        <p>Kelola akun administrator dan kasir (user).</p>
    </div>
    <a class="btn primary" href="{{ route('users.create') }}">＋ Tambah Pengguna</a>
</div>

<form class="filters" method="GET" action="{{ route('users.index') }}">
    <label>Cari Pengguna
        <input name="q" value="{{ request('q') }}" placeholder="Nama atau email...">
    </label>
    <label>Role
        <select name="role">
            <option value="">Semua Role</option>
            <option value="admin" @selected(request('role') === 'admin')>Admin</option>
            <option value="user" @selected(request('role') === 'user')>User / Kasir</option>
        </select>
    </label>
    <button class="btn dark" type="submit">Filter</button>
    <a class="btn light" href="{{ route('users.index') }}">Reset</a>
</form>

<div class="panel">
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Nama</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Total Transaksi</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($users as $u)
                    <tr>
                        <td><b>{{ $u->name }}</b></td>
                        <td>{{ $u->email }}</td>
                        <td>
                            <span class="pill {{ $u->role === 'admin' ? 'info' : '' }}">
                                {{ $u->role === 'admin' ? 'Admin' : 'User / Kasir' }}
                            </span>
                        </td>
                        <td>{{ $u->sales_count }}</td>
                        <td class="actions">
                            <a href="{{ route('users.edit', $u) }}">Edit</a>
                            @if(auth()->id() !== $u->id)
                                <form method="POST" action="{{ route('users.destroy', $u) }}" onsubmit="return confirm('Hapus pengguna ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="link-danger" type="submit">Hapus</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="empty">Belum ada data pengguna.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
