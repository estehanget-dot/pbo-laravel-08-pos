@extends('layouts.app')
@section('title', 'Kategori')
@section('crumb', 'Kategori')

@section('content')
<div class="page-heading">
    <div>
        <span class="eyebrow">MASTER DATA</span>
        <h1>Kategori Produk</h1>
        <p>Kelompokkan produk agar mudah ditemukan di kasir.</p>
    </div>
    <a class="btn primary" href="{{ route('categories.create') }}">＋ Tambah Kategori</a>
</div>

<form class="filters" method="GET" action="{{ route('categories.index') }}">
    <input name="q" value="{{ request('q') }}" placeholder="Cari nama kategori...">
    <button class="btn dark" type="submit">Cari</button>
    <a class="btn light" href="{{ route('categories.index') }}">Reset</a>
</form>

<div class="panel">
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Nama</th>
                    <th>Deskripsi</th>
                    <th>Jumlah Produk</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($categories as $c)
                    <tr>
                        <td><b>{{ $c->name }}</b></td>
                        <td>{{ $c->description ?: '-' }}</td>
                        <td><span class="pill info">{{ $c->products_count }} produk</span></td>
                        <td class="actions">
                            <a href="{{ route('categories.edit', $c) }}">Edit</a>
                            <form method="POST" action="{{ route('categories.destroy', $c) }}" onsubmit="return confirm('Hapus kategori ini?')">
                                @csrf
                                @method('DELETE')
                                <button class="link-danger" type="submit">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="empty">Belum ada kategori.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
