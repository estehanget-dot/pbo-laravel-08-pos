@extends('layouts.app')
@section('title', '419 - Sesi Berakhir')

@section('content')
<div class="panel error-card">
    <span class="eyebrow">KODE ERROR 419</span>
    <h1>Sesi Formulir Kedaluwarsa</h1>
    <p class="muted">Halaman terlalu lama tidak aktif atau token keamanan sudah habis. Muat ulang halaman lalu coba kembali.</p>
    <div class="heading-actions" style="justify-content:center;margin-top:20px">
        <a class="btn primary" href="{{ route('login') }}">Muat Ulang / Login</a>
    </div>
</div>
@endsection
