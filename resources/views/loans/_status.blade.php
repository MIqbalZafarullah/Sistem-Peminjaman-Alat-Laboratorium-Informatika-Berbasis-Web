@php
    $statusLabels = [
        'pending' => 'Menunggu',
        'approved' => 'Disetujui',
        'rejected' => 'Ditolak',
        'returned' => 'Dikembalikan',
    ];
@endphp
<span class="status {{ $loan->is_overdue ? 'status-overdue' : 'status-' . $loan->status }}">{{ $loan->is_overdue ? 'Terlambat' : ($statusLabels[$loan->status] ?? ucfirst($loan->status)) }}</span>
