<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Masuk · LabPinjam</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
<div class="auth-page">
    <aside class="auth-brand-panel">
        <div class="auth-brand-content">
            <a class="brand" href="{{ route('home') }}"><span class="brand-mark"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M9 3h6m-5 0v6.2L4.8 18a2 2 0 0 0 1.7 3h11a2 2 0 0 0 1.7-3L14 9.2V3"/><path d="M7.1 15h9.8M9 12h6"/></svg></span>LabPinjam</a>
            <span class="eyebrow">Laboratorium Informatika</span>
            <h1>Semua alat lab, lebih mudah dipinjam.</h1>
            <p>Temukan perangkat yang kamu butuhkan, cek ketersediaan, dan ajukan peminjaman dalam satu tempat.</p>
            <div class="auth-feature"><span>✓</span> Cek ketersediaan sesuai tanggal peminjaman</div>
            <div class="auth-feature"><span>↗</span> Pantau status pengajuan secara praktis</div>
        </div>
        <div class="auth-art"><svg viewBox="0 0 120 120" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M42 16h36m-30 0v30L25 88a9 9 0 0 0 7.6 14h54.8A9 9 0 0 0 95 88L72 46V16"/><path d="M35 74h50M45 58h30"/><circle cx="51" cy="85" r="3" fill="currentColor"/><circle cx="68" cy="91" r="2" fill="currentColor"/></svg></div>
    </aside>
    <section class="auth-form-panel">
        <div class="auth-form">
            <a class="brand auth-mobile-brand mobile-only" href="{{ route('home') }}"><span class="brand-mark"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M9 3h6m-5 0v6.2L4.8 18a2 2 0 0 0 1.7 3h11a2 2 0 0 0 1.7-3L14 9.2V3"/><path d="M7.1 15h9.8M9 12h6"/></svg></span>LabPinjam</a>
            <span class="eyebrow">Selamat datang kembali</span>
            <h2>Masuk ke akunmu</h2>
            <p class="page-subtitle">Gunakan akun kampus untuk melanjutkan.</p>
            <form method="POST" action="{{ route('login.attempt') }}">
                @csrf
                <div class="field">
                    <label for="email">Email</label>
                    <input class="control" id="email" name="email" type="email" value="{{ old('email') }}" placeholder="nama@kampus.ac.id" autocomplete="email" required autofocus>
                    @error('email')<span class="error-text">{{ $message }}</span>@enderror
                </div>
                <div class="field">
                    <label for="password">Password</label>
                    <div class="password-wrap">
                        <input class="control" id="password" name="password" type="password" placeholder="Masukkan password" autocomplete="current-password" required>
                        <button class="toggle-password" type="button" data-password-toggle="password">Lihat</button>
                    </div>
                    @error('password')<span class="error-text">{{ $message }}</span>@enderror
                </div>
                <label style="display:flex;align-items:center;gap:8px;color:#718096;font-size:12px;margin:4px 0 20px">
                    <input type="checkbox" name="remember" value="1" {{ old('remember') ? 'checked' : '' }}> Ingat saya
                </label>
                <button class="btn btn-primary" type="submit" style="width:100%;padding:13px">Masuk ke LabPinjam <span>→</span></button>
            </form>
            <div class="auth-form-foot">Belum punya akun? <a href="{{ route('register') }}">Daftar sebagai mahasiswa</a></div>
            <div class="footer-note">© {{ date('Y') }} LabPinjam · Sistem Peminjaman Alat Laboratorium</div>
        </div>
    </section>
</div>
</body>
</html>
