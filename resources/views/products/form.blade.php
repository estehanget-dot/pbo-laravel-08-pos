@extends('layouts.app')
@section('title', 'Form Produk')
@section('crumb', 'Produk / Form')

@section('content')
<div class="page-heading">
    <div>
        <h1>{{ $product->exists ? 'Edit' : 'Tambah' }} Produk</h1>
        <p>Lengkapi informasi produk di bawah ini.</p>
    </div>
</div>

<div class="panel form-panel">
    <form method="POST" action="{{ $product->exists ? route('products.update', $product) : route('products.store') }}">
        @csrf
        @if($product->exists)
            @method('PUT')
        @endif

        <div class="form-grid">
            <div>
                <label>Kategori</label>
                <select name="category_id" required>
                    <option value="">Pilih kategori</option>
                    @foreach($categories as $c)
                        <option value="{{ $c->id }}" @selected(old('category_id', $product->category_id) == $c->id)>{{ $c->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label>SKU</label>
                <input name="sku" value="{{ old('sku', $product->sku) }}" required>
            </div>
            <div class="span-2">
                <label>Nama Produk</label>
                <input name="name" value="{{ old('name', $product->name) }}" required>
            </div>
            <div>
                <label>Harga Modal / HPP (Rp)</label>
                <input type="number" min="0" step="1" name="cost_price" value="{{ old('cost_price', (float) ($product->cost_price ?? 0)) }}">
            </div>
            <div>
                <label>Harga Jual (Rp)</label>
                <input type="number" min="0" step="1" name="price" value="{{ old('price', $product->price) }}" required>
            </div>
            <div class="span-2">
                <label>Stok</label>
                <input type="number" min="0" step="1" name="stock" value="{{ old('stock', $product->stock ?? 0) }}" required>
            </div>
            <div class="span-2">
                <label>Deskripsi</label>
                <textarea name="description">{{ old('description', $product->description) }}</textarea>
            </div>
            <div class="span-2">
                <label class="check-label">
                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $product->is_active ?? true))>
                    Produk aktif dan tampil di kasir
                </label>
            </div>
        </div>

        <div class="form-actions">
            <a class="btn light" href="{{ route('products.index') }}">Batal</a>
            <button class="btn primary" type="submit">Simpan Produk</button>
        </div>
    </form>
</div>
@endsection
