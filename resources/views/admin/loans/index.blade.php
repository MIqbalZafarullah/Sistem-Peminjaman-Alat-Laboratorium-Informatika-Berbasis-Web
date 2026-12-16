@extends('layouts.app')
@section('title', 'Pengajuan peminjaman')
@section('content')
    <div class="page-heading">
        <div><div class="eyebrow">Panel administrator</div><h1>Pengajuan peminjaman</h1><p class="page-subtitle">Tinjau permohonan mahasiswa dan kelola proses pengembalian alat.</p></div>
        <a class="btn btn-orange" href="{{ route('admin.loans.overdue') }}">Lihat yang terlambat <span>→</span></a>
    </div>
    <div class="stats-grid">
        @foreach(['pending' => ['Menunggu persetujuan', 'orange', '◷'], 'approved' => ['Sedang dipinjam', 'green', '↗'], 'returned' => ['Sudah dikembalikan', 'purple', '✓'], 'rejected' => ['Ditolak', '', '×']]
            as $status => $meta)
            <a class="panel stat-card" href="{{ route('admin.loans.index', ['status' => $status]) }}">
                <span class="stat-icon {{ $meta[1] }}">{{ $meta[2] }}</span>
                <span><span class="stat-label">{{ $meta[0] }}</span><span class="stat-value" style="display:block">{{ \App\Models\Loan::where('status', $status)->count() }}</span></span>
            </a>
        @endforeach
    </div>
    <section class="panel filter-panel">
        <form class="filter-form" method="GET" action="{{ route('admin.loans.index') }}">
            <div class="field" style="flex:1 1 200px"><label for="status">Status</label><select class="control" id="status" name="status"><option value="">Semua status</option><option value="pending" @selected(($filters['status'] ?? '') === 'pending')>Menunggu</option><option value="approved" @selected(($filters['status'] ?? '') === 'approved')>Disetujui</option><option value="rejected" @selected(($filters['status'] ?? '') === 'rejected')>Ditolak</option><option value="returned" @selected(($filters['status'] ?? '') === 'returned')>Dikembalikan</option></select></div>
            <label style="display:flex;align-items:center;gap:8px;color:#52637b;font-size:12px;font-weight:700;padding:12px 0"><input type="checkbox" name="overdue" value="1" @checked($filters['overdue'] ?? false)> Hanya terlambat</label>
            <button class="btn btn-primary" type="submit">Terapkan filter</button><a class="btn btn-light" href="{{ route('admin.loans.index') }}">Atur ulang</a>
        </form>
    </section>
    <section class="panel">
        @if($loans->count())
            <div class="table-wrap">
                <table class="data-table">
                    <thead><tr><th>Peminjam</th><th>Perangkat</th><th>Jadwal</th><th>Jumlah</th><th>Status</th><th>Aksi</th></tr></thead>
                    <tbody>
                    @foreach($loans as $loan)
                        <tr>
                            <td><div class="table-primary">{{ $loan->user->name }}</div><div class="table-secondary">{{ $loan->user->npm_or_nip }}</div></td>
                            <td><div class="table-primary">{{ $loan->equipment->name }}</div><div class="table-secondary">{{ $loan->equipment->code }}</div></td>
                            <td>{{ $loan->start_date->format('d M Y') }} – {{ $loan->end_date->format('d M Y') }}</td>
                            <td>{{ $loan->quantity }} unit</td><td>@include('loans._status', ['loan' => $loan])</td>
                            <td><a class="btn btn-light btn-small" href="{{ route('admin.loans.show', $loan) }}">Periksa</a></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            @if($loans->hasPages())<div class="pagination"><span>Menampilkan {{ $loans->firstItem() }}–{{ $loans->lastItem() }} dari {{ $loans->total() }} pengajuan</span>{{ $loans->links() }}</div>@endif
        @else
            <div class="empty-state"><div class="empty-icon">✓</div><h3>Tidak ada pengajuan untuk filter ini</h3><p>Pengajuan baru dari mahasiswa akan tampil di halaman ini.</p><a class="btn btn-light btn-small" href="{{ route('admin.loans.index') }}">Tampilkan semua</a></div>
        @endif
    </section>
@endsection
