@extends('layouts.app')
@section('title', 'Form Member')
@section('crumb', 'Member / Form')

@section('content')
<div class="page-heading">
    <h1>{{ $member->exists ? 'Edit' : 'Tambah' }} Member</h1>
</div>
<div class="panel form-panel">
    <form method="POST" action="{{ $member->exists ? route('members.update', $member) : route('members.store') }}">
        @csrf
        @if($member->exists)
            @method('PUT')
        @endif
        <label>Nama</label>
        <input name="name" value="{{ old('name', $member->name) }}" required>
        <label>Nomor telepon</label>
        <input name="phone" value="{{ old('phone', $member->phone) }}" required>
        <label>Email</label>
        <input type="email" name="email" value="{{ old('email', $member->email) }}">
        <label>Poin</label>
        <input type="number" min="0" name="points" value="{{ old('points', $member->points ?? 0) }}">
        <div class="form-actions">
            <a class="btn light" href="{{ route('members.index') }}">Batal</a>
            <button class="btn primary" type="submit">Simpan</button>
        </div>
    </form>
</div>
@endsection
