<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Daftar · LabPinjam</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
<div class="auth-page">
    <aside class="auth-brand-panel">
        <div class="auth-brand-content">
            <a class="brand" href="{{ route('home') }}"><span class="brand-mark"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M9 3h6m-5 0v6.2L4.8 18a2 2 0 0 0 1.7 3h11a2 2 0 0 0 1.7-3L14 9.2V3"/><path d="M7.1 15h9.8M9 12h6"/></svg></span>LabPinjam</a>
            <span class="eyebrow">Mulai sekarang</span>
            <h1>Siap mendukung eksperimen hebatmu.</h1>
            <p>Buat akun mahasiswa untuk melihat inventaris laboratorium dan mengirim pengajuan peminjaman.</p>
            <div class="auth-feature"><span>01</span> Daftar menggunakan NPM dan email</div>
            <div class="auth-feature"><span>02</span> Pilih alat dan tanggal yang tersedia</div>
            <div class="auth-feature"><span>03</span> Tunggu persetujuan pengelola lab</div>
        </div>
        <div class="auth-art"><svg viewBox="0 0 120 120" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M42 16h36m-30 0v30L25 88a9 9 0 0 0 7.6 14h54.8A9 9 0 0 0 95 88L72 46V16"/><path d="M35 74h50M45 58h30"/><path d="m51 87 6 6 13-15"/></svg></div>
    </aside>
    <section class="auth-form-panel">
        <div class="auth-form">
            <a class="brand auth-mobile-brand mobile-only" href="{{ route('home') }}"><span class="brand-mark"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M9 3h6m-5 0v6.2L4.8 18a2 2 0 0 0 1.7 3h11a2 2 0 0 0 1.7-3L14 9.2V3"/><path d="M7.1 15h9.8M9 12h6"/></svg></span>LabPinjam</a>
            <span class="eyebrow">Akun mahasiswa</span>
            <h2>Buat akun baru</h2>
            <p class="page-subtitle">Isi data diri kampus untuk mulai menggunakan layanan.</p>
            <form method="POST" action="{{ route('register.store') }}">
                @csrf
                <div class="field"><label for="name">Nama lengkap</label><input class="control" id="name" name="name" value="{{ old('name') }}" placeholder="Nama sesuai identitas kampus" autocomplete="name" required>@error('name')<span class="error-text">{{ $message }}</span>@enderror</div>
                <div class="field"><label for="npm_or_nip">NPM / NIP</label><input class="control" id="npm_or_nip" name="npm_or_nip" value="{{ old('npm_or_nip') }}" placeholder="Nomor identitas kampus" required>@error('npm_or_nip')<span class="error-text">{{ $message }}</span>@enderror</div>
                <div class="field"><label for="email">Email</label><input class="control" id="email" name="email" type="email" value="{{ old('email') }}" placeholder="nama@kampus.ac.id" autocomplete="email" required>@error('email')<span class="error-text">{{ $message }}</span>@enderror</div>
                <div class="field"><label for="password">Password</label><div class="password-wrap"><input class="control" id="password" name="password" type="password" placeholder="Minimal 8 karakter" autocomplete="new-password" required><button class="toggle-password" type="button" data-password-toggle="password">Lihat</button></div>@error('password')<span class="error-text">{{ $message }}</span>@enderror</div>
                <div class="field"><label for="password_confirmation">Konfirmasi password</label><div class="password-wrap"><input class="control" id="password_confirmation" name="password_confirmation" type="password" placeholder="Ulangi password" autocomplete="new-password" required><button class="toggle-password" type="button" data-password-toggle="password_confirmation">Lihat</button></div></div>
                <button class="btn btn-primary" type="submit" style="width:100%;padding:13px;margin-top:3px">Buat akun <span>→</span></button>
            </form>
            <div class="auth-form-foot">Sudah memiliki akun? <a href="{{ route('login') }}">Masuk di sini</a></div>
            <div class="footer-note">Pendaftaran hanya membuat akun mahasiswa. Akun admin dikelola oleh administrator.</div>
        </div>
    </section>
</div>
</body>
</html>
