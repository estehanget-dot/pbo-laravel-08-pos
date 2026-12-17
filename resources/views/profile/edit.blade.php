@extends('layouts.app')
@section('title', 'Profil Saya')
@section('crumb', 'Profil')

@section('content')
<div class="page-heading">
    <div>
        <span class="eyebrow">PENGATURAN AKUN</span>
        <h1>Profil Saya</h1>
        <p>Perbarui informasi akun dan ubah password Anda secara berkala.</p>
    </div>
</div>

<div class="grid-2">
    <div class="panel">
        <div class="panel-head">
            <div>
                <h2>Informasi Akun</h2>
                <p>Role aktif: <b>{{ $user->role === 'admin' ? 'Administrator' : 'Kasir / User' }}</b></p>
            </div>
        </div>
        <form method="POST" action="{{ route('profile.update') }}" class="form-panel">
            @csrf
            @method('PUT')

            <label>Nama Lengkap</label>
            <input name="name" value="{{ old('name', $user->name) }}" required>

            <label>Email</label>
            <input type="email" name="email" value="{{ old('email', $user->email) }}" required>

            <div class="form-actions">
                <button class="btn primary" type="submit">Simpan Profil</button>
            </div>
        </form>
    </div>

    <div class="panel">
        <div class="panel-head">
            <div>
                <h2>Ganti Password</h2>
                <p>Gunakan minimal 8 karakter untuk keamanan akun.</p>
            </div>
        </div>
        <form method="POST" action="{{ route('profile.password') }}" class="form-panel">
            @csrf
            @method('PUT')

            <label>Password Saat Ini</label>
            <div class="password-wrap">
                <input type="password" name="current_password" required>
                <button type="button" class="pwd-toggle" data-toggle-password>Lihat</button>
            </div>

            <label>Password Baru</label>
            <div class="password-wrap">
                <input type="password" name="password" minlength="8" required>
                <button type="button" class="pwd-toggle" data-toggle-password>Lihat</button>
            </div>

            <label>Konfirmasi Password Baru</label>
            <div class="password-wrap">
                <input type="password" name="password_confirmation" minlength="8" required>
                <button type="button" class="pwd-toggle" data-toggle-password>Lihat</button>
            </div>

            <div class="form-actions">
                <button class="btn dark" type="submit">Ubah Password</button>
            </div>
        </form>
    </div>
</div>
@endsection
