@extends('layouts.app')
@section('title', 'Detail peminjaman')
@section('content')
    <div class="page-heading"><div><div class="eyebrow"><a href="{{ route('loans.index') }}">Riwayat peminjaman</a> / detail</div><h1>Detail pengajuan</h1><p class="page-subtitle">Periksa jadwal dan status peminjaman alat.</p></div><a class="btn btn-light" href="{{ route('loans.index') }}">← Kembali</a></div>
    <div class="detail-grid">
        <section class="panel detail-card">
            <div class="eyebrow">Informasi peminjaman</div><div style="margin-top:12px">@include('loans._status', ['loan' => $loan])</div>
            <div class="detail-list">
                <div class="detail-item"><small>Nama alat</small><strong>{{ $loan->equipment->name }}</strong></div>
                <div class="detail-item"><small>Kode alat</small><strong>{{ $loan->equipment->code }}</strong></div>
                <div class="detail-item"><small>Jumlah</small><strong>{{ $loan->quantity }} unit</strong></div>
                <div class="detail-item"><small>Tanggal mulai</small><strong>{{ $loan->start_date->format('d M Y') }}</strong></div>
                <div class="detail-item"><small>Tanggal selesai</small><strong>{{ $loan->end_date->format('d M Y') }}</strong></div>
                <div class="detail-item"><small>Diajukan pada</small><strong>{{ $loan->created_at->format('d M Y, H:i') }}</strong></div>
                @if($loan->returned_at)<div class="detail-item"><small>Dikembalikan pada</small><strong>{{ $loan->returned_at->format('d M Y, H:i') }}</strong></div>@endif
            </div>
            <div class="detail-item" style="margin-top:20px"><small>Keperluan</small><p style="color:#334967;font-size:13px;line-height:1.7;margin:6px 0 0">{{ $loan->purpose }}</p></div>
            @if($loan->is_overdue)<div class="alert alert-error" style="margin-top:18px;margin-bottom:0"><span>!</span><div>Peminjaman ini terlambat {{ $loan->overdue_days }} hari. Silakan segera kembalikan alat ke laboratorium.</div></div>@endif
        </section>
        <aside class="panel detail-card">
            <div class="detail-banner" style="height:145px"><svg viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="2"><rect x="13" y="17" width="38" height="27" rx="4"/><path d="M20 25h4m5 0h4m5 0h4m-22 8h4m5 0h4m5 0h4M25 51h14m-7-7v7"/></svg></div>
            <h3>{{ $loan->equipment->name }}</h3><p class="page-subtitle">{{ $loan->equipment->category }} · {{ $loan->equipment->code }}</p>
            @if($loan->status === 'pending')
                <div class="inline-note" style="margin-top:19px">Pengajuan sedang menunggu verifikasi admin. Kamu dapat membatalkan selama status masih menunggu.</div>
                <form method="POST" action="{{ route('loans.cancel', $loan) }}" style="margin-top:15px" onsubmit="return confirm('Batalkan pengajuan peminjaman ini?')">@csrf<button class="btn btn-danger" type="submit" style="width:100%">Batalkan pengajuan</button></form>
            @elseif($loan->status === 'approved')
                <div class="inline-note" style="margin-top:19px">Pengajuan disetujui. Silakan ambil dan kembalikan perangkat sesuai jadwal yang tercantum.</div>
            @endif
        </aside>
    </div>
@endsection
