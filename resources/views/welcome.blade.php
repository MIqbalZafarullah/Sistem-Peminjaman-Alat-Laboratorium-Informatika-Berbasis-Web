<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Temukan, cek ketersediaan, dan ajukan peminjaman alat Laboratorium Informatika melalui LabPinjam.">
    <title>LabPinjam · Laboratorium Informatika</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="landing-body">
    <main class="landing-page">
        <section class="landing-hero">
            <div class="landing-stars" aria-hidden="true"></div>
            <header class="landing-header">
                <a class="landing-brand" href="{{ route('home') }}" aria-label="LabPinjam, beranda">
                    <span class="landing-brand-mark">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path d="M9 3h6m-5 0v6.2L4.8 18a2 2 0 0 0 1.7 3h11a2 2 0 0 0 1.7-3L14 9.2V3"/>
                            <path d="M7.1 15h9.8M9 12h6"/>
                        </svg>
                    </span>
                    <span>LabPinjam</span>
                </a>
                <button class="landing-menu-toggle" type="button" aria-label="Buka navigasi" aria-expanded="false" data-menu-toggle>☰</button>
                <nav class="landing-nav-links" data-nav aria-label="Navigasi utama">
                    <a href="#fitur">Fitur</a>
                    <a href="#kategori">Inventaris</a>
                    <a href="#alur">Cara kerja</a>
                </nav>
                <div class="landing-auth-links">
                    <a class="landing-login-link" href="{{ route('login') }}">Masuk</a>
                    <a class="landing-signup-link" href="{{ route('register') }}">Daftar mahasiswa <span>↗</span></a>
                </div>
            </header>

            <div class="landing-hero-content">
                <a class="landing-update-pill" href="#alur">
                    <span class="landing-pill-label">LAB</span>
                    Alur peminjaman yang lebih sederhana
                    <span aria-hidden="true">→</span>
                </a>
                <h1>Peralatan tepat,<br><em>ide hebat</em> jadi nyata.</h1>
                <p class="landing-hero-subtitle">Semua kebutuhan Laboratorium Informatika dalam satu tempat. Temukan alat, cek jadwal, dan ajukan peminjaman dengan mudah.</p>

                <a class="landing-search-cta" href="{{ route('login') }}">
                    <span class="landing-search-symbol" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="10.8" cy="10.8" r="6.8"/><path d="m16 16 4.5 4.5"/></svg>
                    </span>
                    <span class="landing-search-copy">
                        <strong>Mulai cari alat laboratorium</strong>
                        <small>Masuk untuk melihat katalog dan stok sesuai tanggal</small>
                    </span>
                    <span class="landing-search-arrow" aria-hidden="true">↗</span>
                </a>

                <div class="landing-hero-note"><span class="landing-online-dot"></span> Katalog alat lab · Pengajuan online · Persetujuan admin</div>
            </div>

            <a class="landing-scroll-cue" href="#fitur"><span></span> Kenali LabPinjam</a>
        </section>

        <section class="landing-category-strip" id="kategori" aria-label="Kategori inventaris laboratorium">
            <span class="landing-strip-label">JELAJAHI KATEGORI</span>
            <div class="landing-category-list">
                <span><i>⌁</i> Jaringan</span>
                <span><i>◈</i> IoT &amp; Embedded</span>
                <span><i>▣</i> Multimedia</span>
                <span><i>⌘</i> Aksesoris</span>
                <span><i>＋</i> Dan lainnya</span>
            </div>
        </section>

        <section class="landing-overview" id="fitur">
            <div class="landing-overview-copy">
                <span class="landing-section-kicker"><span></span> LABPINJAM UNTUK KAMPUS</span>
                <h2>Riset dan praktikum,<br><em>tanpa repot urus alat.</em></h2>
                <p>Alur peminjaman yang jelas membantu mahasiswa menemukan perangkat yang dibutuhkan, sekaligus memudahkan pengelola memantau inventaris.</p>
                <a class="landing-text-link" href="{{ route('register') }}">Buat akun mahasiswa <span>→</span></a>
            </div>

            <div class="landing-feature-grid">
                <article class="landing-feature">
                    <span class="landing-feature-icon">01 <i>↗</i></span>
                    <strong>Katalog terpusat</strong>
                    <p>Telusuri alat berdasarkan nama, kode inventaris, atau kategori.</p>
                </article>
                <article class="landing-feature">
                    <span class="landing-feature-icon">02 <i>◷</i></span>
                    <strong>Cek stok sesuai jadwal</strong>
                    <p>Lihat ketersediaan berdasarkan rentang tanggal peminjaman.</p>
                </article>
                <article class="landing-feature">
                    <span class="landing-feature-icon">03 <i>✓</i></span>
                    <strong>Persetujuan terkelola</strong>
                    <p>Pengajuan diperiksa admin sebelum peminjaman dikonfirmasi.</p>
                </article>
                <article class="landing-feature">
                    <span class="landing-feature-icon">04 <i>⌂</i></span>
                    <strong>Riwayat transparan</strong>
                    <p>Pantau status pengajuan dan catatan pengembalian alat.</p>
                </article>
            </div>
        </section>

        <section class="landing-process" id="alur">
            <div class="landing-process-heading">
                <span class="landing-section-kicker"><span></span> TIGA LANGKAH MUDAH</span>
                <h2>Dari pencarian sampai siap digunakan.</h2>
            </div>
            <div class="landing-steps">
                <article><span>01</span><div><strong>Pilih perangkat</strong><p>Temukan alat sesuai kebutuhan praktikum atau proyek.</p></div></article>
                <article><span>02</span><div><strong>Tentukan tanggal</strong><p>Cek stok dan kirim pengajuan dengan detail keperluan.</p></div></article>
                <article><span>03</span><div><strong>Tunggu persetujuan</strong><p>Pantau status, lalu ambil alat saat pengajuan disetujui.</p></div></article>
            </div>
        </section>

        <footer class="landing-footer">
            <a class="landing-brand landing-footer-brand" href="{{ route('home') }}">
                <span class="landing-brand-mark"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M9 3h6m-5 0v6.2L4.8 18a2 2 0 0 0 1.7 3h11a2 2 0 0 0 1.7-3L14 9.2V3"/><path d="M7.1 15h9.8M9 12h6"/></svg></span>
                <span>LabPinjam</span>
            </a>
            <span>Sistem Peminjaman Alat Laboratorium Informatika</span>
            <a href="{{ route('login') }}">Masuk ke akun <span>↗</span></a>
        </footer>
    </main>
</body>
</html>
