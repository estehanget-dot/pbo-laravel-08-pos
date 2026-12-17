@extends('layouts.app')
@section('title', 'Pengaturan Toko')
@section('crumb', 'Pengaturan Toko')

@section('content')
<div class="page-heading">
    <div>
        <span class="eyebrow">KONFIGURASI SISTEM</span>
        <h1>Pengaturan Toko</h1>
        <p>Sesuaikan identitas struk, ambang stok menipis, diskon member, dan aturan poin loyalitas.</p>
    </div>
</div>

<div class="panel form-panel">
    <form method="POST" action="{{ route('settings.update') }}">
        @csrf
        @method('PUT')

        <div class="form-grid">
            <div>
                <label>Nama Toko (tampil di Sidebar & Struk)</label>
                <input name="store_name" value="{{ old('store_name', $settings['store_name']) }}" required>
            </div>
            <div>
                <label>Nomor Telepon Toko</label>
                <input name="store_phone" value="{{ old('store_phone', $settings['store_phone']) }}" placeholder="(0729) 21000">
            </div>
            <div class="span-2">
                <label>Alamat Toko</label>
                <input name="store_address" value="{{ old('store_address', $settings['store_address']) }}" placeholder="Jl. Ahmad Yani No. 12">
            </div>
            <div class="span-2">
                <label>Pesan Footer Struk</label>
                <input name="receipt_footer" value="{{ old('receipt_footer', $settings['receipt_footer']) }}" required>
            </div>

            <div>
                <label>Ambang Batas Stok Menipis</label>
                <input type="number" min="1" max="500" name="low_stock_threshold" value="{{ old('low_stock_threshold', $settings['low_stock_threshold']) }}" required>
            </div>
            <div>
                <label>Diskon Otomatis Member (%)</label>
                <input type="number" step="0.5" min="0" max="100" name="member_discount_rate" value="{{ old('member_discount_rate', $settings['member_discount_rate']) }}" required>
            </div>
            <div>
                <label>Nilai Tukar 1 Poin Member (Rp)</label>
                <input type="number" min="1" name="point_rupiah_value" value="{{ old('point_rupiah_value', $settings['point_rupiah_value']) }}" required>
            </div>
            <div>
                <label>Nominal Belanja per 1 Poin (Rp)</label>
                <input type="number" min="100" step="100" name="point_earn_divisor" value="{{ old('point_earn_divisor', $settings['point_earn_divisor']) }}" required>
            </div>
        </div>

        <div class="form-actions">
            <a class="btn light" href="{{ route('dashboard') }}">Kembali</a>
            <button class="btn primary" type="submit">Simpan Pengaturan</button>
        </div>
    </form>
</div>
@endsection
