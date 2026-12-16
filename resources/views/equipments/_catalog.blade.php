@php($isAdmin = request()->routeIs('admin.*'))
    @if(!$isAdmin)
        <section class="hero">
            <div class="hero-copy">
                <div class="eyebrow">Laboratorium Informatika</div>
                <h1>Pinjam alat lab, fokus berkarya.</h1>
                <p>Jelajahi inventaris, cek stok sesuai jadwal, dan kirim pengajuan dengan mudah.</p>
                <a class="btn btn-orange" href="{{ route('loans.create') }}">Mulai pengajuan <span>→</span></a>
            </div>
            <div class="hero-visual" aria-hidden="true">
                <svg viewBox="0 0 120 120" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M37 18h46m-38 0v34L22 91a8 8 0 0 0 6.8 12h62.4A8 8 0 0 0 98 91L75 52V18"/><path d="M31 78h58M43 62h34"/><circle cx="49" cy="88" r="3" fill="currentColor"/><circle cx="68" cy="94" r="2" fill="currentColor"/></svg>
            </div>
        </section>
    @endif
    <div class="page-heading">
        <div>
            <div class="eyebrow">{{ $isAdmin ? 'Manajemen inventaris' : 'Eksplorasi inventaris' }}</div>
            <h1>{{ $isAdmin ? 'Inventaris laboratorium' : 'Temukan alat yang kamu butuhkan' }}</h1>
            <p class="page-subtitle">{{ $isAdmin ? 'Pantau stok, kondisi, dan kelola perangkat laboratorium.' : 'Cari perangkat dan pastikan ketersediaannya sesuai tanggal peminjaman.' }}</p>
        </div>
        @if($isAdmin)
            <a class="btn btn-primary" href="{{ route('admin.equipments.create') }}">＋ Tambah alat</a>
        @else
            <a class="btn btn-orange" href="{{ route('loans.create') }}">＋ Ajukan peminjaman</a>
        @endif
    </div>
    <section class="panel filter-panel">
        <form class="filter-form" method="GET" action="{{ $isAdmin ? route('admin.equipments.index') : route('equipments.index') }}">
            <div class="field" style="flex:2 1 230px">
                <label for="search">Cari alat</label>
                <input class="control" id="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Nama alat atau kode inventaris">
            </div>
            <div class="field">
                <label for="category">Kategori</label>
                <select class="control" id="category" name="category">
                    <option value="">Semua kategori</option>
                    @foreach($categories as $category)
                        <option value="{{ $category }}" @selected(($filters['category'] ?? '') === $category)>{{ $category }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="condition">Kondisi</label>
                <select class="control" id="condition" name="condition">
                    <option value="">Semua kondisi</option>
                    <option value="baik" @selected(($filters['condition'] ?? '') === 'baik')>Baik</option>
                    <option value="rusak_ringan" @selected(($filters['condition'] ?? '') === 'rusak_ringan')>Rusak ringan</option>
                </select>
            </div>
            <div class="field"><label for="start_date">Mulai</label><input class="control" id="start_date" name="start_date" type="date" value="{{ $filters['start_date'] ?? '' }}"></div>
            <div class="field"><label for="end_date">Selesai</label><input class="control" id="end_date" name="end_date" type="date" value="{{ $filters['end_date'] ?? '' }}"></div>
            <button class="btn btn-primary" type="submit">Terapkan</button>
        </form>
    </section>
    <div class="section-head">
        <h2>{{ $equipments->total() }} alat dalam katalog</h2>
        <span class="page-subtitle">Stok dihitung untuk rentang tanggal pilihan</span>
    </div>
    @if($equipments->count())
        <div class="equipment-grid">
            @foreach($equipments as $equipment)
                @include('equipments._card', ['equipment' => $equipment])
            @endforeach
        </div>
        @if($equipments->hasPages())
            <div class="panel" style="margin-top:18px">
                <div class="pagination"><span>Menampilkan {{ $equipments->firstItem() }}–{{ $equipments->lastItem() }} dari {{ $equipments->total() }} alat</span>{{ $equipments->links() }}</div>
            </div>
        @endif
    @else
        <div class="panel empty-state">
            <div class="empty-icon">⌕</div>
            <h3>Alat tidak ditemukan</h3>
            <p>Coba ubah kata kunci atau filter pencarian untuk menemukan perangkat yang sesuai.</p>
            <a class="btn btn-light btn-small" href="{{ $isAdmin ? route('admin.equipments.index') : route('equipments.index') }}">Hapus filter</a>
        </div>
    @endif
