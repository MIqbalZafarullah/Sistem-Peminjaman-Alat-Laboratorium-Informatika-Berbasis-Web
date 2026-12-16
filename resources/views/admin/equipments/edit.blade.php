@extends('layouts.app')
@section('title', 'Edit alat')
@section('content')
    <div class="page-heading"><div><div class="eyebrow">Inventaris laboratorium · {{ $equipment->code }}</div><h1>Edit data alat</h1><p class="page-subtitle">Perbarui informasi inventaris yang dipilih.</p></div></div>
    @include('admin.equipments._form')
    <form method="POST" action="{{ route('admin.equipments.destroy', $equipment) }}" style="margin-top:13px" onsubmit="return confirm('Hapus alat ini dari inventaris? Alat dengan riwayat peminjaman tidak dapat dihapus.')">
        @csrf @method('DELETE')
        <button class="btn btn-danger btn-small" type="submit">Hapus alat</button>
    </form>
@endsection
