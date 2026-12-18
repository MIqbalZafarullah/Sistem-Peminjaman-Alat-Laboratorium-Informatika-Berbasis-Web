# LabPinjam — Sistem Manajemen Peminjaman & Ketersediaan Aset Laboratorium Informatika

**LabPinjam** (LABORA) adalah aplikasi web berbasis **Laravel 10** untuk mengelola inventaris, pengecekan ketersediaan berbasis rentang tanggal, pengajuan peminjaman, verifikasi, pengembalian, serta pemantauan keterlambatan (*overdue monitoring*) aset Laboratorium Informatika.

Aplikasi ini mendukung arsitektur **dual-mode** melalui satu lapis controller: antarmuka web **MVC (Blade + Session)** sekaligus **REST API (JSON + Laravel Sanctum)**.

---

## Tim Pengembang (Project Akhir PBKK)

| Nama | NPM | Peran |
| :--- | :--- | :--- |
| **Muhammad Iqbal Zafarullah** | `G1A024007` | Backend & Data |
| **Nurmelizah** | `G1A024013` | Frontend & Integrasi |
| **Alfarian Adisaputra** | `G1A024039` | QA & Pengembangan |

---

## Fitur Utama & Inovasi

### 1. Autentikasi & Kontrol Akses Berbasis Peran (RBAC)
- Registrasi akun mahasiswa baru dengan penegakan role di server-side (mencegah *privilege escalation*).
- Pemisahan hak akses **Mahasiswa** dan **Admin/Asisten Lab** melalui middleware `EnsureRole`.
- Isolasi kepemilikan data sehingga mahasiswa hanya dapat melihat dan membatalkan pengajuan miliknya sendiri.
- Mendukung autentikasi sesi (Web) maupun Bearer Token **Laravel Sanctum** (REST API).

### 2. Auto-Availability & Conflict Checker *(Inovasi Inti)*
- Perhitungan stok dinamis berbasis **rentang tanggal** (`start_date` s.d. `end_date`), bukan sekadar stok statis, sehingga mendukung pemesanan jadwal mendatang (*future booking*).
- Menggunakan algoritma *sweep-line* (`LoanAvailabilityService::calculatePeakConcurrent`) untuk menghitung puncak pemakaian harian dari seluruh pinjaman `approved` yang tumpang tindih.
- Memperhitungkan pinjaman **terlambat yang belum dikembalikan** (*overdue*, `returned_at IS NULL`) sebagai stok yang masih terpakai hari ini hingga admin mencatat pengembalian.
- Transaksi database (`DB::transaction`) + *row locking* (`lockForUpdate`) saat pengajuan dan persetujuan untuk mencegah *overbooking* akibat permintaan bersamaan.
- Pengecekan ketersediaan real-time di formulir pengajuan mahasiswa dengan *debounce* sisi klien.

### 3. Siklus Peminjaman Lengkap & Overdue Monitoring
- Alur status terstruktur: `pending → approved → returned` atau `pending → rejected`.
- Mahasiswa dapat membatalkan pengajuan yang masih berstatus `pending`.
- Pemantauan keterlambatan otomatis (`is_overdue`, `overdue_days`) melalui halaman khusus **Terlambat** (`/admin/loans/overdue`) hingga pengembalian tercatat (`returned_at`).

### 4. Manajemen Inventaris Alat (Admin)
- CRUD penuh data alat (`code`, `name`, `category`, `total_stock`, `condition`: `baik` / `rusak_ringan`).
- Filter katalog berdasarkan pencarian nama/kode, kategori, kondisi, dan rentang tanggal.
- Proteksi integritas referensial: alat yang sudah memiliki riwayat/pengajuan peminjaman tidak dapat dihapus.

---

## Teknologi yang Digunakan

- **Backend**: PHP `^8.1` (teruji pada PHP `8.3.30`), Laravel `10.x`, Laravel Sanctum `3.x`
- **Frontend**: Blade Templates, Vanilla JavaScript (ES Modules + Fetch API), CSS kustom, Vite `5.x`
- **Basis Data**: MySQL (konfigurasi default di `.env.example`) / SQLite (didukung untuk pengembangan cepat & pengujian terisolasi)
- **Pengujian**: PHPUnit `10.x` (`RefreshDatabase` + SQLite `:memory:`)

---

## Skema Basis Data

| Tabel | Kolom Utama | Relasi |
| :--- | :--- | :--- |
| `users` | `id`, `name`, `npm_or_nip` *(unique)*, `email` *(unique)*, `password`, `role` (`mahasiswa` \| `admin`) | `1:N` ke `loans` |
| `equipments` | `id`, `code` *(unique)*, `name`, `category`, `total_stock`, `condition` (`baik` \| `rusak_ringan`) | `1:N` ke `loans` |
| `loans` | `id`, `user_id`, `equipment_id`, `quantity`, `start_date`, `end_date`, `status` (`pending` \| `approved` \| `rejected` \| `returned`), `purpose`, `returned_at` | `N:1` ke `users` & `equipments` |

---

## Panduan Instalasi & Menjalankan Lokal

### Prasyarat
- PHP `>= 8.1` dengan ekstensi `pdo_mysql`, `pdo_sqlite`, `mbstring`, `openssl`, `zip`
- Composer
- Node.js `>= 18` & npm
- MySQL / MariaDB (atau SQLite untuk mode lokal ringan)

### Langkah Instalasi

1. **Clone repositori**
   ```bash
   git clone https://github.com/MIqbalZafarullah/Sistem-Peminjaman-Alat-Laboratorium-Informatika-Berbasis-Web.git
   cd Sistem-Peminjaman-Alat-Laboratorium-Informatika-Berbasis-Web
   ```

2. **Install dependensi PHP & JavaScript**
   ```bash
   composer install
   npm install
   ```

3. **Konfigurasi environment**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   Sesuaikan konfigurasi database pada `.env`:
   - **Opsi MySQL (default)**: buat database `labpinjam` lalu isi `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`.
   - **Opsi cepat SQLite**:
     ```env
     DB_CONNECTION=sqlite
     ```
     lalu buat file kosong `database/database.sqlite`.

4. **Jalankan migrasi & seeder**
   ```bash
   php artisan migrate --seed
   ```

5. **Build aset frontend & jalankan server**
   ```bash
   npm run build
   php artisan serve
   ```
   Buka aplikasi di `http://127.0.0.1:8000`.

---

## Akun Demo (`DatabaseSeeder`)

Semua akun demo menggunakan password default: **`password`**

| Peran | Email | NPM / NIP |
| :--- | :--- | :--- |
| Admin (Asisten Lab 1) | `admin@labpinjam.test` | `199205142022031001` |
| Admin (Pengelola Lab Jaringan) | `aslab@labpinjam.test` | `199408212023032002` |
| Mahasiswa Demo Satu | `mahasiswa1@labpinjam.test` | `G1A022001` |
| Mahasiswa Demo Dua | `mahasiswa2@labpinjam.test` | `G1A022002` |
| Mahasiswa Demo Tiga | `mahasiswa3@labpinjam.test` | `G1A022003` |

---

## Ringkasan Route Web & REST API

| Area | Web Route (`routes/web.php`) | REST API (`routes/api.php`) | Akses |
| :--- | :--- | :--- | :--- |
| **Auth** | `GET/POST /login`, `GET/POST /register`, `POST /logout`, `GET /me` | `POST /api/login`, `POST /api/register`, `POST /api/logout`, `GET /api/me` | Guest / Auth |
| **Katalog & Stok** | `GET /equipments`, `GET /equipments/{equipment}`, `GET /equipments/{equipment}/availability` | `GET /api/equipments`, `GET /api/equipments/{equipment}`, `GET /api/equipments/{equipment}/availability` | Auth (Semua) |
| **Peminjaman Mahasiswa** | `GET /loans`, `GET /loans/create`, `POST /loans`, `GET /loans/{loan}`, `POST /loans/{loan}/cancel` | `GET /api/loans`, `POST /api/loans`, `GET /api/loans/{loan}`, `POST /api/loans/{loan}/cancel` | `role:mahasiswa` |
| **Inventaris Admin** | `GET/POST /admin/equipments`, `GET /admin/equipments/create`, `GET /admin/equipments/{equipment}/edit`, `PUT/PATCH/DELETE /admin/equipments/{equipment}` | `GET/POST /api/admin/equipments`, `PUT/PATCH/DELETE /api/admin/equipments/{equipment}` | `role:admin` |
| **Verifikasi & Overdue** | `GET /admin/loans`, `GET /admin/loans/overdue`, `GET /admin/loans/{loan}`, `PATCH /admin/loans/{loan}/{approve\|reject\|return}` | `GET /api/admin/loans`, `GET /api/admin/loans/overdue`, `GET /api/admin/loans/{loan}`, `PATCH /api/admin/loans/{loan}/{approve\|reject\|return}` | `role:admin` |

---

## Pengujian & Jaminan Kualitas (QA)

### 1. Feature Test Otomatis (PHPUnit)
Konfigurasi `phpunit.xml` telah menggunakan SQLite `:memory:` sehingga seluruh pengujian berjalan cepat dan terisolasi tanpa memengaruhi database lokal.

```bash
php artisan test --testdox
```

Cakupan pengujian otomatis (**20 tests, 153 assertions — semua PASS**):
- `tests/Feature/AuthAndAccessControlTest.php` — Registrasi & proteksi *privilege escalation*, login redirect sesuai role, RBAC lintas role (`403`), isolasi kepemilikan data, dan alur autentikasi API Sanctum.
- `tests/Feature/LoanAvailabilityAndConflictTest.php` — Perhitungan ketersediaan berbasis rentang tanggal, akurasi *sweep-line peak concurrent*, pemesanan masa depan non-bentrok, pencegahan *overbooking* saat approval, validasi input, dan regresi stok *overdue*.
- `tests/Feature/LoanLifecycleAndOverdueTest.php` — Siklus penuh pengajuan hingga pengembalian, pembatalan `pending` vs `approved`, penolakan & pemblokiran transisi ilegal, serta deteksi & pembersihan *overdue*.
- `tests/Feature/EquipmentManagementTest.php` — CRUD inventaris alat, validasi kode unik/kondisi, dan proteksi hapus alat yang memiliki riwayat peminjaman (`422`).

### 2. Dokumentasi Uji Teknis & Uji Pengguna
- **8 Skenario Uji Teknis (`ST-01` s.d. `ST-08`)** beserta catatan temuan bug stok *overdue* & perbaikannya: [`docs/skenario-uji-teknis.md`](docs/skenario-uji-teknis.md)
- **Uji Pengguna (2 Peserta Simulasi)**, pengukuran waktu sebelum (manual) vs sesudah (LabPinjam), revisi UX, dan keterbatasan sampel: [`docs/hasil-uji-pengguna.md`](docs/hasil-uji-pengguna.md)

---

## Struktur Direktori Penting

```text
app/
├── Http/
│   ├── Controllers/      # AuthenticationController, EquipmentController, LoanController, AdminLoanController
│   ├── Middleware/       # EnsureRole (RBAC)
│   └── Requests/         # FormRequest validasi Auth, Equipment, Loan
├── Models/               # User, Equipment, Loan (scopeOverlapping, scopeOccupyingWindow, scopeOverdue)
└── Services/             # LoanAvailabilityService (sweep-line & transaksi lockForUpdate)
database/
├── migrations/           # Skema users, equipments, loans
└── seeders/              # UserSeeder, EquipmentSeeder, LoanSeeder
docs/
├── skenario-uji-teknis.md
└── hasil-uji-pengguna.md
resources/
├── views/                # Layout & Blade templates (auth, equipments, loans, admin)
├── css/app.css
└── js/app.js             # Live availability check dengan debounce
tests/Feature/            # 4 suite Feature Test otomatis PHPUnit
```

---

## Lisensi

Proyek ini dirilis di bawah lisensi [MIT](https://opensource.org/licenses/MIT).
