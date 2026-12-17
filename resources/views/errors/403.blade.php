@extends('layouts.app')
@section('title', '403 - Akses Ditolak')

@section('content')
<div class="panel error-card">
    <span class="eyebrow">KODE ERROR 403</span>
    <h1>Akses Ditolak</h1>
    <p class="muted">{{ $exception->getMessage() ?: 'Anda tidak memiliki izin untuk membuka halaman atau menjalankan aksi ini.' }}</p>
    <div class="heading-actions" style="justify-content:center;margin-top:20px">
        <a class="btn primary" href="{{ auth()->check() ? route('dashboard') : route('login') }}">
            {{ auth()->check() ? 'Kembali ke Dashboard' : 'Masuk ke Aplikasi' }}
        </a>
        <a class="btn light" href="{{ url()->previous() }}">Halaman Sebelumnya</a>
    </div>
</div>
@endsection
