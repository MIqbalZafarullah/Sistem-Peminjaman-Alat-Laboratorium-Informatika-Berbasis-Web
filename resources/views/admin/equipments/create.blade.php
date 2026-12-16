@extends('layouts.app')
@section('title', 'Tambah alat')
@section('content')
    <div class="page-heading"><div><div class="eyebrow">Inventaris laboratorium</div><h1>Tambah alat baru</h1><p class="page-subtitle">Lengkapi identitas dan kondisi perangkat yang akan dicatat.</p></div></div>
    @include('admin.equipments._form')
@endsection
