@extends('layouts.app')
@section('title', 'Peminjaman terlambat')
@section('content')
    <div class="page-heading">
        <div><div class="eyebrow">Pemantauan pengembalian</div><h1>Peminjaman terlambat</h1><p class="page-subtitle">Daftar peminjaman disetujui yang melewati tanggal selesai dan belum dikembalikan.</p></div>
        <a class="btn btn-light" href="{{ route('admin.loans.index') }}">← Semua pengajuan</a>
    </div>
    <section class="panel">
        @if($loans->count())
            <div class="table-wrap">
                <table class="data-table">
                    <thead><tr><th>Peminjam</th><th>Perangkat</th><th>Jatuh tempo</th><th>Terlambat</th><th>Jumlah</th><th></th></tr></thead>
                    <tbody>
                    @foreach($loans as $loan)
                        <tr>
                            <td><div class="table-primary">{{ $loan->user->name }}</div><div class="table-secondary">{{ $loan->user->npm_or_nip }}</div></td>
                            <td><div class="table-primary">{{ $loan->equipment->name }}</div><div class="table-secondary">{{ $loan->equipment->code }}</div></td>
                            <td>{{ $loan->end_date->format('d M Y') }}</td><td><span class="status status-overdue">{{ $loan->overdue_days }} hari</span></td><td>{{ $loan->quantity }} unit</td>
                            <td><a class="btn btn-primary btn-small" href="{{ route('admin.loans.show', $loan) }}">Proses pengembalian</a></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            @if($loans->hasPages())<div class="pagination"><span>Menampilkan {{ $loans->firstItem() }}–{{ $loans->lastItem() }} dari {{ $loans->total() }} peminjaman</span>{{ $loans->links() }}</div>@endif
        @else
            <div class="empty-state"><div class="empty-icon">✓</div><h3>Semua pengembalian tercatat</h3><p>Tidak ada peminjaman yang terlambat saat ini.</p><a class="btn btn-light btn-small" href="{{ route('admin.loans.index') }}">Kembali ke pengajuan</a></div>
        @endif
    </section>
@endsection
