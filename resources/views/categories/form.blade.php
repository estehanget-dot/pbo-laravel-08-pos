@extends('layouts.app')
@section('title', 'Form Kategori')
@section('crumb', 'Kategori / Form')

@section('content')
<div class="page-heading">
    <h1>{{ $category->exists ? 'Edit' : 'Tambah' }} Kategori</h1>
</div>
<div class="panel form-panel">
    <form method="POST" action="{{ $category->exists ? route('categories.update', $category) : route('categories.store') }}">
        @csrf
        @if($category->exists)
            @method('PUT')
        @endif
        <label>Nama kategori</label>
        <input name="name" value="{{ old('name', $category->name) }}" required>
        <label>Deskripsi</label>
        <textarea name="description">{{ old('description', $category->description) }}</textarea>
        <div class="form-actions">
            <a class="btn light" href="{{ route('categories.index') }}">Batal</a>
            <button class="btn primary" type="submit">Simpan</button>
        </div>
    </form>
</div>
@endsection
