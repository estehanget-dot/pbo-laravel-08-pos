@extends('layouts.app')
@section('title', 'Form Pengguna')
@section('crumb', 'Pengguna / Form')

@section('content')
<div class="page-heading">
    <h1>{{ $user->exists ? 'Edit' : 'Tambah' }} Pengguna</h1>
</div>
<div class="panel form-panel">
    <form method="POST" action="{{ $user->exists ? route('users.update', $user) : route('users.store') }}">
        @csrf
        @if($user->exists)
            @method('PUT')
        @endif

        <div class="form-grid">
            <div>
                <label>Nama Lengkap</label>
                <input name="name" value="{{ old('name', $user->name) }}" required>
            </div>
            <div>
                <label>Email</label>
                <input type="email" name="email" value="{{ old('email', $user->email) }}" required>
            </div>
            <div>
                <label>Role</label>
                <select name="role" required>
                    <option value="user" @selected(old('role', $user->role) === 'user')>User / Kasir</option>
                    <option value="admin" @selected(old('role', $user->role) === 'admin')>Admin</option>
                </select>
            </div>
            <div></div>
            <div>
                <label>Password {{ $user->exists ? '(kosongkan jika tidak diubah)' : '' }}</label>
                <div class="password-wrap">
                    <input type="password" name="password" {{ $user->exists ? '' : 'required' }} minlength="8">
                    <button type="button" class="pwd-toggle" data-toggle-password>Lihat</button>
                </div>
            </div>
            <div>
                <label>Konfirmasi Password</label>
                <div class="password-wrap">
                    <input type="password" name="password_confirmation" {{ $user->exists ? '' : 'required' }} minlength="8">
                    <button type="button" class="pwd-toggle" data-toggle-password>Lihat</button>
                </div>
            </div>
        </div>

        <div class="form-actions">
            <a class="btn light" href="{{ route('users.index') }}">Batal</a>
            <button class="btn primary" type="submit">Simpan Pengguna</button>
        </div>
    </form>
</div>
@endsection
