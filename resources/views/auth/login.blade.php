@extends('layouts.app')
@section('title', 'Login - SmartCash')

@section('content')
<div class="login-wrap">
    <div class="login-panel">
        <span class="eyebrow">SELAMAT DATANG KEMBALI</span>
        <h1>Login <em>SmartCash</em></h1>
        <p class="muted">Masuk untuk mulai mengelola toko Anda.</p>
        <form method="POST" action="{{ route('login.process') }}">
            @csrf
            <label>Email</label>
            <input type="email" name="email" value="{{ old('email') }}" placeholder="nama@email.com" required autofocus>
            <label>Password</label>
            <div class="password-wrap">
                <input type="password" name="password" placeholder="Masukkan password" required>
                <button type="button" class="pwd-toggle" data-toggle-password>Lihat</button>
            </div>
            <label class="check-label">
                <input type="checkbox" name="remember" value="1"> Ingat saya di perangkat ini
            </label>
            <button class="btn primary full" type="submit">Masuk ke Dashboard →</button>
        </form>
        <small class="muted">
            Demo Admin: <b>admin@smartcash.test</b> / password<br>
            Demo Kasir: <b>kasir@smartcash.test</b> / password
        </small>
    </div>
    <div class="login-side">
        <div class="side-circle">S</div>
        <h2>Semua transaksi<br>lebih terkendali.</h2>
        <p>Satu tempat untuk operasional penjualan harian, manajemen stok, loyalitas member, dan laporan omzet.</p>
    </div>
</div>
@endsection
