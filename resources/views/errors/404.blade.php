@extends('layouts.app')
@section('title', '404 - Halaman Tidak Ditemukan')

@section('content')
<div class="panel error-card">
    <span class="eyebrow">KODE ERROR 404</span>
    <h1>Halaman Tidak Ditemukan</h1>
    <p class="muted">Alamat yang Anda buka tidak tersedia atau data yang dicari telah dihapus.</p>
    <div class="heading-actions" style="justify-content:center;margin-top:20px">
        <a class="btn primary" href="{{ auth()->check() ? route('dashboard') : route('home') }}">
            {{ auth()->check() ? 'Kembali ke Dashboard' : 'Ke Beranda' }}
        </a>
    </div>
</div>
@endsection
