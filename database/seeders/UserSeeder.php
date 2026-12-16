<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Seed synthetic/anonymous admin and student accounts for LabPinjam.
     */
    public function run(): void
    {
        $users = [
            [
                'name' => 'Asisten Laboratorium 1',
                'npm_or_nip' => '199205142022031001',
                'email' => 'admin@labpinjam.test',
                'password' => Hash::make('password'),
                'role' => User::ROLE_ADMIN,
            ],
            [
                'name' => 'Pengelola Lab Jaringan',
                'npm_or_nip' => '199408212023032002',
                'email' => 'aslab@labpinjam.test',
                'password' => Hash::make('password'),
                'role' => User::ROLE_ADMIN,
            ],
            [
                'name' => 'Mahasiswa Demo Satu',
                'npm_or_nip' => 'G1A022001',
                'email' => 'mahasiswa1@labpinjam.test',
                'password' => Hash::make('password'),
                'role' => User::ROLE_MAHASISWA,
            ],
            [
                'name' => 'Mahasiswa Demo Dua',
                'npm_or_nip' => 'G1A022002',
                'email' => 'mahasiswa2@labpinjam.test',
                'password' => Hash::make('password'),
                'role' => User::ROLE_MAHASISWA,
            ],
            [
                'name' => 'Mahasiswa Demo Tiga',
                'npm_or_nip' => 'G1A022003',
                'email' => 'mahasiswa3@labpinjam.test',
                'password' => Hash::make('password'),
                'role' => User::ROLE_MAHASISWA,
            ],
        ];

        foreach ($users as $userData) {
            User::updateOrCreate(
                ['email' => $userData['email']],
                $userData
            );
        }
    }
}
