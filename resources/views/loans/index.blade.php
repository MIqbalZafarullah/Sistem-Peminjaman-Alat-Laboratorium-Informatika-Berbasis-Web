@extends('layouts.app')
@section('title', 'Riwayat peminjaman')
@section('content')
    <div class="page-heading">
        <div><div class="eyebrow">Area mahasiswa</div><h1>Riwayat peminjaman</h1><p class="page-subtitle">Pantau pengajuan, jadwal peminjaman, dan status pengembalian alatmu.</p></div>
        <a class="btn btn-orange" href="{{ route('loans.create') }}">＋ Buat pengajuan</a>
    </div>
    <div class="stats-grid">
        @foreach(['pending' => ['Menunggu', 'orange'], 'approved' => ['Disetujui', 'green'], 'returned' => ['Dikembalikan', 'purple'], 'rejected' => ['Ditolak', '']]
            as $status => $meta)
            <a class="panel stat-card" href="{{ route('loans.index', ['status' => $status]) }}">
                <span class="stat-icon {{ $meta[1] }}">{{ $status === 'pending' ? '◷' : ($status === 'approved' ? '✓' : ($status === 'returned' ? '↩' : '×')) }}</span>
                <span><span class="stat-label">{{ $meta[0] }}</span><span class="stat-value" style="display:block">{{ auth()->user()->loans()->where('status', $status)->count() }}</span></span>
            </a>
        @endforeach
    </div>
    <section class="panel filter-panel">
        <form class="filter-form" method="GET" action="{{ route('loans.index') }}">
            <div class="field" style="flex:1 1 200px"><label for="status">Status pengajuan</label>
                <select class="control" id="status" name="status">
                    <option value="">Semua status</option>
                    <option value="pending" @selected(($filters['status'] ?? '') === 'pending')>Menunggu</option>
                    <option value="approved" @selected(($filters['status'] ?? '') === 'approved')>Disetujui</option>
                    <option value="rejected" @selected(($filters['status'] ?? '') === 'rejected')>Ditolak</option>
                    <option value="returned" @selected(($filters['status'] ?? '') === 'returned')>Dikembalikan</option>
                </select>
            </div>
            <label style="display:flex;align-items:center;gap:8px;color:#52637b;font-size:12px;font-weight:700;padding:12px 0"><input type="checkbox" name="overdue" value="1" @checked($filters['overdue'] ?? false)> Hanya terlambat</label>
            <button class="btn btn-primary" type="submit">Terapkan filter</button>
            <a class="btn btn-light" href="{{ route('loans.index') }}">Atur ulang</a>
        </form>
    </section>
    <section class="panel">
        @if($loans->count())
            <div class="table-wrap">
                <table class="data-table">
                    <thead><tr><th>Perangkat</th><th>Tanggal peminjaman</th><th>Jumlah</th><th>Status</th><th>Keperluan</th><th></th></tr></thead>
                    <tbody>
                    @foreach($loans as $loan)
                        <tr>
                            <td><div class="table-primary">{{ $loan->equipment->name }}</div><div class="table-secondary">{{ $loan->equipment->code }}</div></td>
                            <td>{{ $loan->start_date->format('d M Y') }} – {{ $loan->end_date->format('d M Y') }}</td>
                            <td>{{ $loan->quantity }} unit</td><td>@include('loans._status', ['loan' => $loan])</td>
                            <td>{{ \Illuminate\Support\Str::limit($loan->purpose, 48) }}</td>
                            <td><a class="btn btn-light btn-small" href="{{ route('loans.show', $loan) }}">Detail</a></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            @if($loans->hasPages())
                <div class="pagination"><span>Menampilkan {{ $loans->firstItem() }}–{{ $loans->lastItem() }} dari {{ $loans->total() }} pengajuan</span>{{ $loans->links() }}</div>
            @endif
        @else
            <div class="empty-state"><div class="empty-icon">↗</div><h3>Belum ada pengajuan</h3><p>Pengajuan yang kamu kirim akan muncul di sini beserta status dan jadwal peminjaman.</p><a class="btn btn-primary btn-small" href="{{ route('loans.create') }}">Cari alat untuk dipinjam</a></div>
        @endif
    </section>
@endsection
