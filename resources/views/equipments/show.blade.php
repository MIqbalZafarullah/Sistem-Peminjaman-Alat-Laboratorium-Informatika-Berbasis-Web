@extends('layouts.app')

@section('title', $equipment->name)

@section('content')
    <div class="page-heading">
        <div>
            <div class="eyebrow"><a href="{{ route('equipments.index') }}">Katalog alat</a> / detail</div>
            <h1>{{ $equipment->name }}</h1>
            <p class="page-subtitle">Informasi perangkat dan ketersediaannya untuk jadwal yang dipilih.</p>
        </div>
        <a class="btn btn-light" href="{{ route('equipments.index') }}">← Kembali ke katalog</a>
    </div>
    <div class="detail-grid">
        <section class="panel detail-card">
            <div class="detail-banner">
                <svg viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="2"><rect x="13" y="17" width="38" height="27" rx="4"/><path d="M20 25h4m5 0h4m5 0h4m-22 8h4m5 0h4m5 0h4M25 51h14m-7-7v7"/></svg>
            </div>
            <span class="category-tag">{{ $equipment->category }}</span>
            <h2 style="margin-top:7px">{{ $equipment->name }}</h2>
            <p class="page-subtitle">Kode inventaris: <strong>{{ $equipment->code }}</strong></p>
            <div class="detail-list">
                <div class="detail-item"><small>Total stok</small><strong>{{ $equipment->total_stock }} unit</strong></div>
                <div class="detail-item"><small>Kondisi</small><strong>{{ $equipment->condition === 'baik' ? 'Baik' : 'Rusak ringan' }}</strong></div>
                <div class="detail-item"><small>Stok terpakai pada jadwal</small><strong>{{ $availability['booked_stock'] }} unit</strong></div>
                <div class="detail-item"><small>Jadwal ketersediaan</small><strong>{{ \Illuminate\Support\Carbon::parse($availability['start_date'])->format('d M Y') }} – {{ \Illuminate\Support\Carbon::parse($availability['end_date'])->format('d M Y') }}</strong></div>
            </div>
        </section>
        <aside class="panel detail-card">
            <div class="eyebrow">Ketersediaan alat</div>
            <h2 style="margin-top:8px">{{ $availability['available_stock'] }} <span style="font-size:13px;font-weight:600;color:#76869b">dari {{ $availability['total_stock'] }} unit</span></h2>
            <p class="page-subtitle">Stok tersedia selama rentang tanggal ini.</p>
            <form method="GET" action="{{ route('equipments.show', $equipment) }}" style="margin-top:20px">
                <div class="field"><label for="start_date">Tanggal mulai</label><input class="control" id="start_date" name="start_date" type="date" value="{{ $availability['start_date'] }}" required></div>
                <div class="field" style="margin-top:13px"><label for="end_date">Tanggal selesai</label><input class="control" id="end_date" name="end_date" type="date" value="{{ $availability['end_date'] }}" required></div>
                <button class="btn btn-light" style="width:100%;margin-top:15px" type="submit">Cek tanggal lain</button>
            </form>
            @if(!auth()->user()->isAdmin())
                <a class="btn btn-primary" style="width:100%;margin-top:11px" href="{{ route('loans.create', ['equipment_id' => $equipment->id, 'start_date' => $availability['start_date'], 'end_date' => $availability['end_date']]) }}">Ajukan peminjaman <span>→</span></a>
            @endif
        </aside>
    </div>
@endsection
