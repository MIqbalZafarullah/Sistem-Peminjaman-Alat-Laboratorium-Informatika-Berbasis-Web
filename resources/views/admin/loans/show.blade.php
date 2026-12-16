@extends('layouts.app')
@section('title', 'Periksa pengajuan')
@section('content')
    <div class="page-heading"><div><div class="eyebrow">Pengajuan #{{ $loan->id }}</div><h1>Periksa peminjaman</h1><p class="page-subtitle">Tinjau kebutuhan, jadwal, dan ketersediaan sebelum memproses permohonan.</p></div><a class="btn btn-light" href="{{ route('admin.loans.index') }}">← Semua pengajuan</a></div>
    <div class="detail-grid">
        <section class="panel detail-card">
            <div class="eyebrow">Rincian pengajuan</div><div style="margin-top:12px">@include('loans._status', ['loan' => $loan])</div>
            <div class="detail-list">
                <div class="detail-item"><small>Nama mahasiswa</small><strong>{{ $loan->user->name }}</strong></div>
                <div class="detail-item"><small>NPM / NIP</small><strong>{{ $loan->user->npm_or_nip }}</strong></div>
                <div class="detail-item"><small>Email</small><strong>{{ $loan->user->email }}</strong></div>
                <div class="detail-item"><small>Perangkat</small><strong>{{ $loan->equipment->name }}</strong></div>
                <div class="detail-item"><small>Jadwal</small><strong>{{ $loan->start_date->format('d M Y') }} – {{ $loan->end_date->format('d M Y') }}</strong></div>
                <div class="detail-item"><small>Jumlah diminta</small><strong>{{ $loan->quantity }} unit</strong></div>
                <div class="detail-item"><small>Stok tersedia</small><strong>{{ $availability['available_stock'] }} dari {{ $availability['total_stock'] }} unit</strong></div>
                <div class="detail-item"><small>Tanggal pengajuan</small><strong>{{ $loan->created_at->format('d M Y, H:i') }}</strong></div>
            </div>
            <div class="detail-item" style="margin-top:20px"><small>Keperluan mahasiswa</small><p style="color:#334967;font-size:13px;line-height:1.7;margin:6px 0 0">{{ $loan->purpose }}</p></div>
            @if($loan->is_overdue)<div class="alert alert-error" style="margin-top:18px;margin-bottom:0"><span>!</span><div>Terlambat {{ $loan->overdue_days }} hari. Pastikan alat diterima kembali dan catat pengembalian.</div></div>@endif
        </section>
        <aside class="panel detail-card">
            <div class="eyebrow">Tindakan admin</div><h2 style="margin-top:8px">Perbarui status</h2>
            <p class="page-subtitle">Tindakan berikut akan langsung mengubah status peminjaman.</p>
            @if($loan->status === 'pending')
                <div class="inline-note" style="margin-top:18px">{{ $availability['is_available'] ? 'Stok cukup untuk memenuhi pengajuan pada jadwal tersebut.' : 'Stok saat ini tidak mencukupi untuk pengajuan ini. Persetujuan dapat gagal jika ketersediaan belum berubah.' }}</div>
                <div class="status-actions">
                    <form method="POST" action="{{ route('admin.loans.approve', $loan) }}" onsubmit="return confirm('Setujui pengajuan peminjaman ini?')">@csrf @method('PATCH')<button class="btn btn-primary" type="submit" @disabled(!$availability['is_available'])>Setujui</button></form>
                    <form method="POST" action="{{ route('admin.loans.reject', $loan) }}" onsubmit="return confirm('Tolak pengajuan peminjaman ini?')">@csrf @method('PATCH')<button class="btn btn-danger" type="submit">Tolak</button></form>
                </div>
            @elseif($loan->status === 'approved')
                <div class="inline-note" style="margin-top:18px">Catat pengembalian setelah alat diterima dari mahasiswa.</div>
                <form method="POST" action="{{ route('admin.loans.return', $loan) }}" style="margin-top:16px" onsubmit="return confirm('Catat alat sudah dikembalikan?')">@csrf @method('PATCH')<button class="btn btn-primary" type="submit">✓ Catat pengembalian</button></form>
            @else
                <div class="inline-note" style="margin-top:18px">Pengajuan ini sudah diproses dengan status {{ $loan->status }}. Tidak ada tindakan lanjutan yang tersedia.</div>
            @endif
            <a class="btn btn-light" style="width:100%;margin-top:14px" href="{{ route('admin.loans.index') }}">Kembali ke daftar</a>
        </aside>
    </div>
@endsection
