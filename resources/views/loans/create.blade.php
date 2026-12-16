@extends('layouts.app')
@section('title', 'Ajukan peminjaman')
@section('content')
    <div class="page-heading">
        <div><div class="eyebrow">Pengajuan baru</div><h1>Ajukan peminjaman alat</h1><p class="page-subtitle">Isi detail kebutuhanmu. Stok akan diverifikasi berdasarkan rentang tanggal.</p></div>
        <a class="btn btn-light" href="{{ route('equipments.index') }}">Lihat katalog</a>
    </div>
    <div class="detail-grid">
        <form class="panel form-card" style="max-width:none" method="POST" action="{{ route('loans.store') }}" data-loan-form data-equipment-base="{{ url('/equipments') }}">
            @csrf
            <div class="form-grid">
                <div class="field field-full"><label for="equipment_id">Pilih alat</label>
                    <select class="control" id="equipment_id" name="equipment_id" required data-equipment-select>
                        <option value="">Pilih perangkat dari inventaris</option>
                        @foreach($equipments as $equipment)
                            <option value="{{ $equipment->id }}" @selected(old('equipment_id', request('equipment_id')) == $equipment->id)>{{ $equipment->name }} · {{ $equipment->code }} · {{ $equipment->total_stock }} unit</option>
                        @endforeach
                    </select>
                    @error('equipment_id')<span class="error-text">{{ $message }}</span>@enderror
                </div>
                <div class="field"><label for="quantity">Jumlah unit</label><input class="control" id="quantity" name="quantity" type="number" min="1" step="1" value="{{ old('quantity', 1) }}" required data-availability-input>@error('quantity')<span class="error-text">{{ $message }}</span>@enderror</div>
                <div class="field"><label for="start_date">Tanggal mulai</label><input class="control" id="start_date" name="start_date" type="date" min="{{ now()->toDateString() }}" value="{{ old('start_date', request('start_date')) }}" required data-start-date>@error('start_date')<span class="error-text">{{ $message }}</span>@enderror</div>
                <div class="field"><label for="end_date">Tanggal selesai</label><input class="control" id="end_date" name="end_date" type="date" min="{{ old('start_date', request('start_date', now()->toDateString())) }}" value="{{ old('end_date', request('end_date')) }}" required data-end-date>@error('end_date')<span class="error-text">{{ $message }}</span>@enderror</div>
                <div class="field field-full"><label for="purpose">Keperluan peminjaman</label><textarea class="control" id="purpose" name="purpose" maxlength="1000" minlength="3" placeholder="Jelaskan kegiatan atau praktikum yang membutuhkan alat ini..." required>{{ old('purpose') }}</textarea><span class="field-hint">Maksimal 1.000 karakter. Permohonan akan menunggu persetujuan admin.</span>@error('purpose')<span class="error-text">{{ $message }}</span>@enderror</div>
            </div>
            <div class="alert" style="margin:18px 0 0;background:#f1f7ff;color:#315b88;border:1px solid #dcecff" data-availability-message role="status">Pilih alat dan tanggal untuk melihat ketersediaan stok.</div>
            <div class="form-actions"><a class="btn btn-light" href="{{ route('loans.index') }}">Batal</a><button class="btn btn-primary" type="submit">Kirim pengajuan <span>→</span></button></div>
        </form>
        <aside class="panel detail-card">
            <div class="eyebrow">Sebelum mengajukan</div><h2 style="margin-top:8px">Alur peminjaman</h2>
            <div class="detail-list" style="grid-template-columns:1fr">
                <div class="detail-item"><small>01 · Pilih alat</small><strong>Tentukan perangkat dan jumlah unit.</strong></div>
                <div class="detail-item"><small>02 · Atur jadwal</small><strong>Stok dihitung untuk tanggal mulai hingga selesai.</strong></div>
                <div class="detail-item"><small>03 · Tunggu persetujuan</small><strong>Admin akan memeriksa dan memperbarui status pengajuan.</strong></div>
            </div>
            <div class="inline-note" style="margin-top:19px">Pengajuan berstatus menunggu dapat dibatalkan dari halaman Riwayat sebelum diproses.</div>
        </aside>
    </div>
@endsection
