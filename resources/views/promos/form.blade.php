@extends('layouts.app')
@section('title', 'Form Promo')
@section('crumb', 'Promo / Form')

@section('content')
<div class="page-heading">
    <h1>{{ $promo->exists ? 'Edit' : 'Tambah' }} Promo</h1>
</div>
<div class="panel form-panel">
    <form method="POST" action="{{ $promo->exists ? route('promos.update', $promo) : route('promos.store') }}">
        @csrf
        @if($promo->exists)
            @method('PUT')
        @endif

        <div class="form-grid">
            <div>
                <label>Kode Promo</label>
                <input name="code" value="{{ old('code', $promo->code) }}" placeholder="contoh: HEMAT10" required>
            </div>
            <div>
                <label>Nama Promo</label>
                <input name="name" value="{{ old('name', $promo->name) }}" required>
            </div>
            <div>
                <label>Persentase Diskon (%)</label>
                <input type="number" step="0.01" min="1" max="100" name="discount_percent" value="{{ old('discount_percent', $promo->discount_percent) }}" required>
            </div>
            <div>
                <label>Maksimal Potongan (Rp)</label>
                <input type="number" step="1" min="0" name="max_discount" value="{{ old('max_discount', $promo->max_discount ?? 30000) }}" required>
            </div>
            <div>
                <label>Minimal Belanja (Rp)</label>
                <input type="number" step="1" min="0" name="min_purchase" value="{{ old('min_purchase', $promo->min_purchase ?? 0) }}" required>
            </div>
            <div>
                <label>Tanggal Mulai (opsional)</label>
                <input type="date" name="starts_at" value="{{ old('starts_at', $promo->starts_at?->format('Y-m-d')) }}">
            </div>
            <div>
                <label>Tanggal Berakhir (opsional)</label>
                <input type="date" name="ends_at" value="{{ old('ends_at', $promo->ends_at?->format('Y-m-d')) }}">
            </div>
            <div class="span-2">
                <label class="check-label">
                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $promo->is_active ?? true))>
                    Promo aktif dan dapat digunakan di kasir
                </label>
            </div>
        </div>

        <div class="form-actions">
            <a class="btn light" href="{{ route('promos.index') }}">Batal</a>
            <button class="btn primary" type="submit">Simpan Promo</button>
        </div>
    </form>
</div>
@endsection
