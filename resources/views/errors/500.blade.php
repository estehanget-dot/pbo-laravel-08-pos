@extends('layouts.app')
@section('title', '500 - Kesalahan Server')

@section('content')
<div class="panel error-card">
    <span class="eyebrow">KODE ERROR 500</span>
    <h1>Terjadi Gangguan Sistem</h1>
    <p class="muted">Permintaan Anda belum dapat diproses saat ini. Periksa koneksi database atau coba beberapa saat lagi.</p>
    <div class="heading-actions" style="justify-content:center;margin-top:20px">
        <a class="btn primary" href="{{ auth()->check() ? route('dashboard') : route('home') }}">Kembali ke Beranda</a>
    </div>
</div>
@endsection
