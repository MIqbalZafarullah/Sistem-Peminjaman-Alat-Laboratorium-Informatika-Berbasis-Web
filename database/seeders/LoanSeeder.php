<?php

namespace Database\Seeders;

use App\Models\Equipment;
use App\Models\Loan;
use App\Models\User;
use Illuminate\Database\Seeder;

class LoanSeeder extends Seeder
{
    /**
     * Seed synthetic loan scenarios: active, future, overdue, pending, rejected, and returned.
     */
    public function run(): void
    {
        if (Loan::query()->exists()) {
            return;
        }

        $mhs1 = User::where('email', 'mahasiswa1@labpinjam.test')->firstOrFail();
        $mhs2 = User::where('email', 'mahasiswa2@labpinjam.test')->firstOrFail();
        $mhs3 = User::where('email', 'mahasiswa3@labpinjam.test')->firstOrFail();

        $proyektor = Equipment::where('code', 'LAB-PRJ-001')->firstOrFail();
        $hdmi = Equipment::where('code', 'LAB-CBL-002')->firstOrFail();
        $router = Equipment::where('code', 'LAB-NET-003')->firstOrFail();
        $esp32 = Equipment::where('code', 'LAB-IOT-004')->firstOrFail();
        $switch = Equipment::where('code', 'LAB-NET-006')->firstOrFail();

        $today = now()->startOfDay();

        $loans = [
            // 1. Peminjaman aktif saat ini (approved)
            [
                'user_id' => $mhs1->id,
                'equipment_id' => $proyektor->id,
                'quantity' => 2,
                'start_date' => $today->toDateString(),
                'end_date' => $today->copy()->addDays(2)->toDateString(),
                'status' => Loan::STATUS_APPROVED,
                'purpose' => 'Presentasi seminar proposal tugas akhir di Ruang Lab 1.',
                'returned_at' => null,
            ],
            // 2. Booking jadwal mendatang pada alat yang sama (tidak bentrok dengan jadwal aktif)
            [
                'user_id' => $mhs2->id,
                'equipment_id' => $proyektor->id,
                'quantity' => 1,
                'start_date' => $today->copy()->addDays(5)->toDateString(),
                'end_date' => $today->copy()->addDays(7)->toDateString(),
                'status' => Loan::STATUS_APPROVED,
                'purpose' => 'Workshop internal himpunan mahasiswa Informatika.',
                'returned_at' => null,
            ],
            // 3. Peminjaman terlambat / overdue (approved & end_date sudah lewat, belum dikembalikan)
            [
                'user_id' => $mhs3->id,
                'equipment_id' => $router->id,
                'quantity' => 2,
                'start_date' => $today->copy()->subDays(5)->toDateString(),
                'end_date' => $today->copy()->subDays(2)->toDateString(),
                'status' => Loan::STATUS_APPROVED,
                'purpose' => 'Praktikum routing statis dan konfigurasi VLAN mata kuliah Jaringan Komputer.',
                'returned_at' => null,
            ],
            // 4. Pengajuan baru berstatus pending (menunggu verifikasi admin)
            [
                'user_id' => $mhs2->id,
                'equipment_id' => $esp32->id,
                'quantity' => 4,
                'start_date' => $today->copy()->addDay()->toDateString(),
                'end_date' => $today->copy()->addDays(3)->toDateString(),
                'status' => Loan::STATUS_PENDING,
                'purpose' => 'Prototipe proyek IoT pemantauan suhu ruangan lab.',
                'returned_at' => null,
            ],
            // 5. Pengajuan pending pada alat yang sedang dipakai sebagian (sisa stok masih cukup: 3 - 2 = 1)
            [
                'user_id' => $mhs3->id,
                'equipment_id' => $proyektor->id,
                'quantity' => 1,
                'start_date' => $today->toDateString(),
                'end_date' => $today->copy()->addDay()->toDateString(),
                'status' => Loan::STATUS_PENDING,
                'purpose' => 'Demo aplikasi kelompok PBKK di ruang diskusi.',
                'returned_at' => null,
            ],
            // 6. Pengajuan ditolak (rejected)
            [
                'user_id' => $mhs1->id,
                'equipment_id' => $switch->id,
                'quantity' => 2,
                'start_date' => $today->copy()->subDay()->toDateString(),
                'end_date' => $today->copy()->addDay()->toDateString(),
                'status' => Loan::STATUS_REJECTED,
                'purpose' => 'Pengujian jaringan di luar jam operasional laboratorium.',
                'returned_at' => null,
            ],
            // 7. Peminjaman yang sudah dikembalikan (returned)
            [
                'user_id' => $mhs1->id,
                'equipment_id' => $hdmi->id,
                'quantity' => 3,
                'start_date' => $today->copy()->subDays(7)->toDateString(),
                'end_date' => $today->copy()->subDays(4)->toDateString(),
                'status' => Loan::STATUS_RETURNED,
                'purpose' => 'Kebutuhan presentasi praktikum Pemrograman Web.',
                'returned_at' => $today->copy()->subDays(4)->setTime(15, 30),
            ],
        ];

        foreach ($loans as $loanData) {
            Loan::create($loanData);
        }
    }
}
