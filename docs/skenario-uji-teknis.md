# Skenario & Hasil Uji Teknis — LabPinjam

- **Penguji (QA)**: Alfarian Adisaputra (`G1A024039`)
- **Tanggal Pengujian**: 17 Desember 2026
- **Lingkungan Uji**: PHP `8.3.30`, Laravel `10.50.5`, PHPUnit `10.5.67`, SQLite `:memory:` + data seed (`DatabaseSeeder`: 5 user, 8 alat, 7 pinjaman contoh)
- **Cakupan**: Web MVC, REST API (Sanctum), RBAC, Auto-Availability & Conflict Checker, Siklus Peminjaman, CRUD Inventaris, dan Overdue Monitoring.

---

## Ringkasan Hasil Pengujian

| Kode | Modul / Fitur | Hasil Uji Awal | Revisi | Hasil Uji Akhir |
| :--- | :--- | :---: | :---: | :---: |
| **ST-01** | Registrasi, Login, & Proteksi Privilege Escalation | LULUS | — | **LULUS** |
| **ST-02** | Role-Based Access Control (RBAC) & Isolasi Kepemilikan Data | LULUS | — | **LULUS** |
| **ST-03** | Katalog Alat, Filter Multi-Kriteria, & Cek Ketersediaan Real-Time | LULUS | — | **LULUS** |
| **ST-04** | Validasi Input Pengajuan & Pembatalan (`pending` vs `approved`) | LULUS | — | **LULUS** |
| **ST-05** | Deteksi Konflik Jadwal, Pencegahan Overbooking, & Pemesanan Mendatang | LULUS | — | **LULUS** |
| **ST-06** | Siklus Penuh Peminjaman (`pending → approved → returned / rejected`) | LULUS | — | **LULUS** |
| **ST-07** | CRUD Inventaris Alat & Proteksi Penghapusan (*Referential Integrity*) | LULUS | — | **LULUS** |
| **ST-08** | Overdue Monitoring & Dampak Pinjaman Terlambat terhadap Stok Hari Ini | **GAGAL (Bug #1)** | Perbaikan `Loan::scopeOccupyingWindow` & `LoanAvailabilityService` + nav aktif | **LULUS** |

---

## Rincian 8 Skenario Uji Teknis

### ST-01 — Registrasi, Login, & Proteksi Privilege Escalation
- **Tujuan**: Memastikan proses autentikasi berjalan sesuai role dan pengguna tidak dapat menaikkan hak akses menjadi `admin` lewat payload registrasi.
- **Prasyarat**: Database ter-seed (`admin@labpinjam.test`, `mahasiswa1@labpinjam.test`, password `password`).
- **Langkah Uji**:
  1. Kirim `POST /register` (dan `POST /api/register`) dengan payload `role: "admin"`.
  2. Kirim `POST /login` dengan password salah.
  3. Login sebagai `mahasiswa1@labpinjam.test` dan `admin@labpinjam.test`.
- **Hasil Diharapkan**: Registrasi berhasil dengan role tetap `mahasiswa`; login gagal mengembalikan error validasi (`422`); login valid mengarahkan mahasiswa ke katalog alat dan admin ke daftar pengajuan (atau mengembalikan Sanctum Bearer token di API).
- **Hasil Aktual**:
  - `POST /api/register` → HTTP `201`, `user.role = mahasiswa` (payload `admin` diabaikan).
  - Login password salah → HTTP `422`.
  - Login admin → HTTP `200` (`role = admin`), redirect web ke `admin.loans.index`.
  - Login mahasiswa → HTTP `200` (`role = mahasiswa`), redirect web ke `equipments.index`.
- **Status**: **LULUS** (terverifikasi juga oleh `AuthAndAccessControlTest`).

---

### ST-02 — Role-Based Access Control (RBAC) & Isolasi Kepemilikan Data
- **Tujuan**: Memastikan pembatasan akses berbasis peran (`EnsureRole`) dan isolasi kepemilikan data antar mahasiswa.
- **Prasyarat**: Akun `mahasiswa1`, `mahasiswa2`, `admin`; pinjaman `#4` milik `mahasiswa2`.
- **Langkah Uji**:
  1. Login sebagai `mahasiswa1`, akses `GET /admin/loans` dan `POST /admin/equipments`.
  2. Login sebagai `admin`, akses `GET /loans`, `GET /loans/create`, dan `POST /loans`.
  3. Login sebagai `mahasiswa1`, coba lihat `GET /loans/4` dan batalkan `POST /loans/4/cancel` (milik `mahasiswa2`).
- **Hasil Diharapkan**: Seluruh percobaan akses lintas peran dan lintas kepemilikan ditolak dengan HTTP `403 Forbidden`.
- **Hasil Aktual**:
  - Mahasiswa → route Admin: HTTP `403`.
  - Admin → route Mahasiswa: HTTP `403`.
  - Mahasiswa 1 → lihat pinjaman Mahasiswa 2: HTTP `403`.
  - Mahasiswa 1 → batalkan pinjaman Mahasiswa 2: HTTP `403` (record tetap utuh).
- **Status**: **LULUS** (terverifikasi juga oleh `AuthAndAccessControlTest`).

---

### ST-03 — Katalog Alat, Filter Multi-Kriteria, & Cek Ketersediaan Real-Time
- **Tujuan**: Memastikan pencarian/filter katalog dan perhitungan stok dinamis pada rentang tanggal berjalan akurat.
- **Prasyarat**: Data seed `Proyektor Epson EB-X500` (`LAB-PRJ-001`, `total_stock = 3`) memiliki 1 pinjaman `approved` hari ini (`qty = 2`) dan 1 pinjaman `pending` hari ini (`qty = 1`).
- **Langkah Uji**:
  1. Akses `GET /api/equipments?search=Proyektor&category=Multimedia&condition=baik&start_date=HARI_INI&end_date=HARI_INI`.
  2. Akses `GET /api/equipments/{id}/availability?start_date=HARI_INI&end_date=HARI_INI&quantity=1`.
- **Hasil Diharapkan**: Hanya `LAB-PRJ-001` yang muncul dengan `total_stock = 3`, `booked_stock = 2` (pinjaman `pending` tidak mengurangi stok), `available_stock = 1`, `is_available = true`.
- **Hasil Aktual**:
  - Filter katalog: HTTP `200`, hasil `LAB-PRJ-001` (`total=3`, `booked=2`, `avail=1`).
  - Endpoint availability: HTTP `200`, `is_available = true`.
- **Status**: **LULUS** (terverifikasi juga oleh `LoanAvailabilityAndConflictTest`).

---

### ST-04 — Validasi Input Pengajuan & Pembatalan (`pending` vs `approved`)
- **Tujuan**: Memastikan validasi form pengajuan menolak input tidak valid dan mahasiswa hanya bisa membatalkan pengajuan berstatus `pending`.
- **Prasyarat**: Login sebagai `mahasiswa1`; pinjaman `#1` milik `mahasiswa1` berstatus `approved`.
- **Langkah Uji**:
  1. Kirim `POST /api/loans` dengan `quantity = 0`, `start_date = kemarin`, `end_date < start_date`, `purpose = "ab"`.
  2. Kirim pengajuan valid untuk `Kabel HDMI 5 Meter` (`qty = 2`, `H+1` s/d `H+2`).
  3. Batalkan pengajuan baru tersebut (`POST /api/loans/{id}/cancel`).
  4. Coba batalkan pinjaman `#1` yang sudah `approved` (`POST /api/loans/1/cancel`).
- **Hasil Diharapkan**: Pengajuan invalid ditolak (`422` pada 4 field); pengajuan valid tersimpan sebagai `pending` (`201`); pembatalan `pending` sukses (`200`); pembatalan `approved` ditolak (`422`).
- **Hasil Aktual**:
  - Invalid submission: HTTP `422` (`errors: quantity, start_date, end_date, purpose`).
  - Valid submission: HTTP `201`, `id = 8`, `status = pending`.
  - Cancel `pending`: HTTP `200` (data terhapus).
  - Cancel `approved`: HTTP `422` (data tetap `approved`).
- **Status**: **LULUS** (terverifikasi juga oleh `LoanAvailabilityAndConflictTest` & `LoanLifecycleAndOverdueTest`).

---

### ST-05 — Deteksi Konflik Jadwal, Pencegahan Overbooking, & Pemesanan Mendatang
- **Tujuan**: Memverifikasi inovasi **Auto-Availability & Conflict Checker** (Desain B berbasis rentang tanggal + *row locking* transaksional) terhadap skenario bentrok dan pemesanan masa depan.
- **Prasyarat**: `Switch Gigabit 8-Port` (`LAB-NET-006`, `total_stock = 4`).
- **Langkah Uji**:
  1. `mahasiswa1` dan `mahasiswa2` masing-masing mengajukan `qty = 3` untuk rentang tanggal yang sama (`H+10` s/d `H+12`).
  2. Admin menyetujui pengajuan `mahasiswa1` (`PATCH /api/admin/loans/{id1}/approve`).
  3. Admin mencoba menyetujui pengajuan `mahasiswa2` (`PATCH /api/admin/loans/{id2}/approve`).
  4. `mahasiswa2` mengajukan `qty = 4` untuk rentang masa depan yang tidak beririsan (`H+15` s/d `H+16`).
- **Hasil Diharapkan**: Kedua pengajuan awal masuk `pending` (`201`); persetujuan pertama sukses (`200`); persetujuan kedua ditolak (`422`) karena sisa stok hanya 1 unit; pemesanan masa depan yang tidak beririsan tetap berhasil (`201`).
- **Hasil Aktual**:
  - Pengajuan 1 & 2: HTTP `201` & `201`.
  - Approve 1: HTTP `200`.
  - Approve 2 (bentrok/overbook): HTTP `422` (status tetap `pending`).
  - Pemesanan masa depan non-bentrok: HTTP `201`.
- **Status**: **LULUS** (terverifikasi juga oleh `LoanAvailabilityAndConflictTest` termasuk pengujian *sweep-line peak concurrent*).

---

### ST-06 — Siklus Penuh Peminjaman (`pending → approved → returned / rejected`)
- **Tujuan**: Memastikan transisi status peminjaman berjalan konsisten, mencatat `returned_at`, memulihkan stok, dan menolak transisi ilegal.
- **Prasyarat**: Lanjutan dari ST-05 (`loan1` berstatus `approved`, `loan2` berstatus `pending`).
- **Langkah Uji**:
  1. Admin mencatat pengembalian `loan1` (`PATCH /api/admin/loans/{id1}/return`).
  2. Cek kembali ketersediaan `Switch Gigabit 8-Port` pada rentang `H+10` s/d `H+12`.
  3. Admin menolak `loan2` (`PATCH /api/admin/loans/{id2}/reject`).
  4. Admin mencoba menyetujui ulang `loan2` yang sudah `rejected`.
- **Hasil Diharapkan**: Pengembalian berhasil (`status = returned`, `returned_at` terisi) dan stok kembali 4 unit; penolakan berhasil (`status = rejected`); percobaan approve ulang ditolak (`422`).
- **Hasil Aktual**:
  - Return `loan1`: HTTP `200`, `returned_at` terisi, `available_stock` kembali `4`.
  - Reject `loan2`: HTTP `200`.
  - Re-approve `loan2`: HTTP `422`.
- **Status**: **LULUS** (terverifikasi juga oleh `LoanLifecycleAndOverdueTest`).

---

### ST-07 — CRUD Inventaris Alat & Proteksi Penghapusan (*Referential Integrity*)
- **Tujuan**: Memastikan admin dapat mengelola data alat secara penuh sambil menjaga integritas riwayat peminjaman.
- **Prasyarat**: Login sebagai `admin`; `Proyektor Epson EB-X500` (`LAB-PRJ-001`) memiliki riwayat pinjaman.
- **Langkah Uji**:
  1. Tambah alat baru `LAB-QA-001` (`Oscilloscope Digital`, stok 2, kondisi `baik`).
  2. Coba tambah lagi alat dengan kode duplikat `LAB-QA-001`.
  3. Perbarui `LAB-QA-001` menjadi stok 3 dan kondisi `rusak_ringan`.
  4. Hapus `LAB-QA-001` (belum pernah dipinjam).
  5. Coba hapus `LAB-PRJ-001` (memiliki riwayat peminjaman).
- **Hasil Diharapkan**: Create (`201`), duplikat ditolak (`422`), Update (`200`), Delete alat tanpa riwayat (`200`), Delete alat dengan riwayat ditolak (`422`).
- **Hasil Aktual**:
  - Create: HTTP `201` | Duplikat: HTTP `422` | Update: HTTP `200` | Delete tanpa riwayat: HTTP `200` | Delete dengan riwayat: HTTP `422`.
- **Status**: **LULUS** (terverifikasi juga oleh `EquipmentManagementTest`).

---

### ST-08 — Overdue Monitoring & Dampak Peminjaman Terlambat terhadap Stok Hari Ini
- **Tujuan**: Memastikan pinjaman yang lewat jatuh tempo (`approved`, `returned_at = null`, `end_date < hari ini`) terdeteksi di menu **Terlambat** sekaligus mengurangi stok fisik yang tersedia hari ini sampai benar-benar dikembalikan.
- **Prasyarat**: Data seed Loan `#3` (`Mahasiswa Demo Tiga`, `Router Mikrotik RB941` `LAB-NET-003`, `total_stock = 5`, `qty = 2`, `end_date = H-2`, `status = approved`, `returned_at = null`).
- **Langkah Uji**:
  1. Akses `GET /api/admin/loans/overdue`.
  2. Cek ketersediaan `Router Mikrotik RB941` hari ini (`start_date = HARI_INI`, `end_date = HARI_INI`, `quantity = 4`).
  3. Catat pengembalian Loan `#3` (`PATCH /api/admin/loans/3/return`).
  4. Cek ulang ketersediaan hari ini (`quantity = 5`) dan daftar `/api/admin/loans/overdue`.
- **Temuan Uji Awal (GAGAL — Bug #1)**:
  - Daftar overdue mendeteksi Loan `#3` (`overdue_days = 2`), **tetapi** pengecekan stok hari ini mengembalikan `booked_stock = 0, available_stock = 5` karena `scopeOverlapping` hanya memeriksa `end_date >= start_date`, sehingga 2 unit router yang belum dikembalikan dianggap tersedia.
  - Temuan minor UI tambahan: pada `resources/views/layouts/app.blade.php`, tautan navigasi **Terlambat** tidak menyala aktif saat dibuka (yang menyala justru **Pengajuan** karena wildcard `admin.loans.*`).
- **Revisi yang Dilakukan**:
  1. Menambahkan `Loan::scopeOccupyingWindow()` di `app/Models/Loan.php` dan memperbarui `LoanAvailabilityService.php` agar pinjaman `approved` yang terlambat (`returned_at IS NULL` dan `end_date < hari ini`) tetap dihitung menempati stok hingga hari ini (*effective end = today*), tanpa memblokir jadwal masa depan yang tidak menyentuh hari ini.
  2. Memperbaiki kondisi kelas `.active` pada navigasi admin di `resources/views/layouts/app.blade.php`.
  3. Menambahkan test regresi `test_overdue_unreturned_loan_reduces_todays_available_stock_until_returned` di `tests/Feature/LoanAvailabilityAndConflictTest.php`.
- **Hasil Uji Ulang (LULUS)**:
  - Overdue list: HTTP `200`, `count = 1`, `loan_id = 3`, `overdue_days = 2`.
  - Ketersediaan Router hari ini saat overdue: `booked_stock = 2`, `available_stock = 3`, `is_available = false` (untuk permintaan 4 unit).
  - Return Loan `#3`: HTTP `200` → ketersediaan langsung pulih (`booked_stock = 0`, `available_stock = 5`) dan `overdue count = 0`.
  - Seluruh suite PHPUnit: **20 passed (153 assertions)** dalam 1,79 detik.
- **Status**: **LULUS (setelah revisi)**.
