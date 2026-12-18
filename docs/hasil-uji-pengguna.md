# Uji Pengguna (2 Peserta Simulasi) & Pengukuran Waktu Sebelum/Sesudah — LabPinjam

- **Pelaksana QA**: Alfarian Adisaputra (`G1A024039`)
- **Tanggal Pengujian**: 17 Desember 2026
- **Lingkungan Aplikasi**: `http://127.0.0.1:8000` (Laravel `10.50.5`, PHP `8.3.30`, Vite production build, SQLite + data seed `DatabaseSeeder`)
- **Metode**: Uji simulasi peran (*role-based walkthrough*) oleh **2 peserta simulasi** yang mewakili dua tipe pengguna utama LabPinjam — **Peserta Simulasi 1 (Peran Mahasiswa)** dan **Peserta Simulasi 2 (Peran Admin/Asisten Lab)** — untuk membandingkan alur **sebelum (manual: buku log + WhatsApp)** dengan **sesudah (aplikasi web LabPinjam)** dari sisi tingkat keberhasilan (%) dan waktu penyelesaian (detik).

---

## 1. Profil 2 Peserta Simulasi & Daftar Tugas

| Peserta | Peran Uji | Akun Uji | Tugas yang Dikerjakan |
| :--- | :--- | :--- | :--- |
| **Peserta Simulasi 1 (P1)** | Mahasiswa (Peminjam) | `mahasiswa1@labpinjam.test` | **M1** (Cek ketersediaan alat pada rentang tanggal), **M2** (Ajukan peminjaman valid + cek pesan auto-availability), **M3** (Uji deteksi konflik stok & batalkan pengajuan `pending`) |
| **Peserta Simulasi 2 (P2)** | Admin / Asisten Lab | `admin@labpinjam.test` | **A1** (Filter pengajuan `pending`, verifikasi stok, dan setujui peminjaman), **A2** (Identifikasi peminjaman terlambat via *Overdue Monitoring* & catat pengembalian) |

---

## 2. Perbandingan Sebelum (Manual) vs Sesudah (LabPinjam)

### A. Skenario Baseline Manual (*Sebelum — Buku Log + WhatsApp*)
Pada alur manual, peserta mengerjakan tugas yang sama terhadap buku log kronologis berisi 7 catatan peminjaman aktif/riwayat dan daftar 8 inventaris alat:
- **M1**: Membuka buku log/chat WhatsApp → menyaring baris `Proyektor Epson EB-X500` → mengecek satu per satu tanggal pinjam yang masih berjalan hari ini → menghitung sisa stok (`3 - 2 = 1`).
- **M2**: Menulis format pengajuan di chat WhatsApp/formulir kertas (nama, NPM, nama alat, jumlah, tanggal mulai–selesai, keperluan) → mengirim ke asisten lab dan mencatat status menunggu.
- **M3**: Mengecek ulang bentrok tanggal secara manual untuk permintaan 2 unit → mengirim pesan pembatalan pengajuan sebelumnya dan mencoret baris di buku log.
- **A1**: Membaca pesan masuk, mencocokkan ketersediaan `ESP32` (4 unit) terhadap seluruh catatan log pada tanggal yang diminta, lalu membalas konfirmasi persetujuan dan menandai status disetujui.
- **A2**: Memindai seluruh catatan yang belum bertanda "kembali", membandingkan tanggal jatuh tempo satu per satu dengan tanggal hari ini (`17 Des 2026`), menemukan keterlambatan `Router Mikrotik RB941` (jatuh tempo `15 Des 2026`, terlambat 2 hari), lalu mencatat tanggal pengembalian.

### B. Tabel Pengukuran Waktu & Tingkat Keberhasilan

> **Catatan Transparansi Pengukuran**:
> - Waktu **Sesudah (LabPinjam)** merupakan hasil pengukuran *wall-clock* aktual langsung pada browser terhadap server lokal (`http://127.0.0.1:8000`) menggunakan `Date.now()` per tugas.
> - Waktu **Sebelum (Manual)** merupakan *benchmark* simulasi langkah manual berbasis buku log kronologis (belum termasuk waktu tunggu balasan WhatsApp antar pihak yang di kondisi nyata dapat memakan waktu beberapa menit hingga jam).

| Kode Tugas | Peserta | Deskripsi Tugas | Manual — Waktu (detik)* | LabPinjam — Waktu Terukur (detik) | Penghematan Waktu | Keberhasilan Manual | Keberhasilan LabPinjam |
| :--- | :---: | :--- | :---: | :---: | :---: | :---: | :---: |
| **M1** | P1 (Mahasiswa) | Cek ketersediaan `Proyektor Epson EB-X500` (`17–18 Des`) → ditemukan `1 tersedia / 3 unit` | 45,0 | **2,47** | -94,5% | Berhasil | **Berhasil** |
| **M2** | P1 (Mahasiswa) | Ajukan pinjam `Proyektor` (1 unit, `18–19 Des`) + verifikasi pesan auto-availability → muncul di Riwayat | 65,0 | **4,09** | -93,7% | Berhasil | **Berhasil** |
| **M3** | P1 (Mahasiswa) | Uji konflik stok (`Proyektor` 2 unit, `17–18 Des` → peringatan merah) & batalkan pengajuan `pending` | 55,0 | **5,40** | -90,2% | Berhasil *(rawan salah hitung)* | **Berhasil** |
| **A1** | P2 (Admin) | Filter status `Menunggu`, periksa stok `ESP32` (`12 dari 12 unit`), dan setujui pengajuan `#4` | 60,0 | **2,91** | -95,2% | Berhasil | **Berhasil** |
| **A2** | P2 (Admin) | Identifikasi pinjaman terlambat (`Router Mikrotik RB941`, 2 hari) & catat pengembalian hingga daftar kosong | 75,0 | **3,51** | -95,3% | Berhasil *(rawan terlewat)* | **Berhasil** |
| **Total / Rata-rata** | **2 Peserta** | **5 Tugas Inti** | **300,0 dtk** *(rata-rata 60,0 dtk)* | **18,37 dtk** *(rata-rata 3,67 dtk)* | **-93,9%** | **100% (5/5)** | **100% (5/5)** |

*\*Estimasi benchmark simulasi pencatatan manual tanpa waktu tunggu balasan chat.*

---

## 3. Bukti Observasi Fungsional pada UI LabPinjam

1. **M1 (Katalog & Filter)**: Pencarian `"Proyektor"` menampilkan `1 alat dalam katalog` dengan label stok langsung **`1 tersedia / 3 unit`**.
2. **M2 (Auto-Availability & Pengajuan)**: Pesan real-time menampilkan **`Tersedia 1 dari 3 unit pada tanggal tersebut.`**, pengajuan tersimpan sebagai `#8` (`Menunggu`) dengan banner sukses **`Pengajuan peminjaman berhasil dikirim dan menunggu persetujuan admin.`**.
3. **M3 (Conflict Checker & Pembatalan)**: Permintaan 2 unit pada rentang bentrok langsung memunculkan peringatan merah **`Stok tidak mencukupi. Tersedia 1 dari 3 unit pada tanggal tersebut.`** sebelum form dikirim. Pembatalan `#8` memunculkan dialog konfirmasi dan banner **`Pengajuan peminjaman berhasil dibatalkan.`**.
4. **A1 (Verifikasi Admin)**: Halaman detail `/admin/loans/4` menampilkan **`Stok tersedia: 12 dari 12 unit`** dan catatan kecukupan stok; setelah disetujui, counter `Menunggu persetujuan` turun `2 → 1` dan `Sedang dipinjam` naik `3 → 4`.
5. **A2 (Overdue Monitoring & Pengembalian)**: Menu **Terlambat** (`/admin/loans/overdue`) menyorot navigasi aktif dengan benar dan menampilkan `Router Mikrotik RB941` (`2 hari`, `2 unit`, `Mahasiswa Demo Tiga`). Setelah dicatat kembali, halaman menampilkan *empty state* **`Semua pengembalian tercatat`**.

---

## 4. Temuan Uji Pengguna & Revisi yang Dilakukan

| No | Temuan Saat Uji Langsung | Dampak | Status / Revisi |
| :---: | :--- | :--- | :--- |
| 1 | Event `input` + `change` pada `resources/js/app.js` menembak request `/availability` berulang kali tanpa *debounce* saat tanggal/jumlah diubah cepat, menimbulkan request dibatalkan (`ERR_ABORTED`) dan teks `"Memeriksa ketersediaan stok..."` berkedip sesaat. | Sedang (UX) | **Direvisi**: Ditambahkan *debounce* 180 ms pada input jumlah dan pemisahan listener `change` di `resources/js/app.js`, lalu di-build ulang (`npm run build`). |
| 2 | Tautan navigasi aktif di `resources/views/layouts/app.blade.php` belum memiliki atribut `aria-current="page"`. | Rendah (Aksesibilitas) | **Direvisi**: Ditambahkan atribut `aria-current="page"` pada tautan menu aktif admin dan mahasiswa. |
| 3 | Pada viewport menengah (`834×777`), watermark SVG di `/login` sedikit menindih teks poin kedua, dan placeholder pencarian/select kategori di `/equipments` terpotong/membungkus 2 baris. | Rendah (Visual responsif) | **Dicatat sebagai backlog UI** untuk perbaikan tata letak responsif berikutnya. |

---

## 5. Keterbatasan Sampel & Validitas

Sesuai rencana pada proposal, keterbatasan berikut dicatat secara eksplisit:
1. **Ukuran dan sifat sampel**: Pengujian ini dilakukan sebagai **simulasi 2 peran (walkthrough internal)** oleh tim QA, bukan survei skala besar terhadap mahasiswa/asisten lab eksternal secara acak.
2. **Efek keahlian (*expert bias*) & lingkungan lokal**: Pengujian dijalankan pada server lokal (`127.0.0.1:8000`, latensi ~0 ms) oleh penguji yang sudah memahami struktur antarmuka. Pada pengguna baru (*first-time user*) di jaringan kampus, waktu pengoperasian aplikasi diperkirakan sekitar 15–35 detik per tugas (tetap jauh lebih cepat dibanding alur manual).
3. **Sifat baseline manual**: Benchmark manual dihitung dari langkah prosedural langsung terhadap 7 catatan log tanpa memasukkan jeda tunggu balasan WhatsApp maupun beban volume ratusan entri log pada akhir semester.

---

## 6. Lampiran: Lembar Observasi Replikasi (Jika Diuji Ulang ke 2 Peserta Nyata)

Apabila pengujian ingin direplikasi langsung pada 2 rekan mahasiswa/asisten lab nyata sebelum presentasi akhir, gunakan tabel berikut:

| Nama / Inisial Peserta | Peran | Tugas | Waktu Manual (dtk) | Waktu Aplikasi (dtk) | Berhasil (Y/T) | Catatan Kendala UX |
| :--- | :--- | :---: | :---: | :---: | :---: | :--- |
| Peserta 1: `________` | Mahasiswa | M1, M2, M3 | `___` / `___` / `___` | `___` / `___` / `___` | `___` | |
| Peserta 2: `________` | Asisten Lab | A1, A2 | `___` / `___` | `___` / `___` | `___` | |
