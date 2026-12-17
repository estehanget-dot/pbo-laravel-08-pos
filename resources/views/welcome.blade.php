@extends('layouts.app')
@section('title', 'SmartCash - Point of Sale')

@section('content')
<div class="hero">
    <div class="hero-copy">
        <span class="eyebrow">SMART RETAIL MANAGEMENT</span>
        <h1>Kelola penjualan<br><em>lebih mudah.</em></h1>
        <p>SmartCash membantu bisnis mengelola produk, transaksi kasir, pelanggan, promo, dan laporan penjualan dalam satu sistem terintegrasi.</p>
        @auth
            <a class="btn primary" href="{{ route('dashboard') }}">Buka Dashboard →</a>
        @else
            <a class="btn primary" href="{{ route('login') }}">Masuk ke Aplikasi →</a>
        @endauth
        <div class="hero-points">
            <span>✓ Transaksi cepat</span>
            <span>✓ Stok terpantau</span>
            <span>✓ Laporan otomatis</span>
        </div>
    </div>

    <div class="hero-art">
        <div class="orb"></div>
        <div class="receipt-card">
            <div class="receipt-head">SMARTCASH <span>●</span></div>
            <small>STRUK PEMBELIAN</small>
            <hr>
            <div class="receipt-line"><span>Roti Cokelat x2</span><b>24.000</b></div>
            <div class="receipt-line"><span>Air Mineral x1</span><b>5.000</b></div>
            <hr>
            <div class="receipt-total"><span>TOTAL</span><b>Rp 29.000</b></div>
            <div class="receipt-paid">TERIMA KASIH TELAH BERBELANJA</div>
        </div>
        <div class="float-tag">↗ Penjualan tercatat</div>
    </div>
</div>

<div class="feature-grid">
    <div class="feature">
        <b>01</b>
        <h3>Manajemen Produk</h3>
        <p>Atur harga, kategori, SKU, penyesuaian stok, dan status aktif dengan mudah.</p>
    </div>
    <div class="feature">
        <b>02</b>
        <h3>Kasir Terintegrasi</h3>
        <p>Hitung transaksi, diskon member/promo/poin, kembalian, dan struk cetak otomatis.</p>
    </div>
    <div class="feature">
        <b>03</b>
        <h3>Laporan Penjualan</h3>
        <p>Pantau ringkasan omzet, produk terlaris, pembatalan transaksi, dan ekspor CSV.</p>
    </div>
</div>
@endsection
