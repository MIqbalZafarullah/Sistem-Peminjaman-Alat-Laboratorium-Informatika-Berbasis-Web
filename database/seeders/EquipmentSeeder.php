<?php

namespace Database\Seeders;

use App\Models\Equipment;
use Illuminate\Database\Seeder;

class EquipmentSeeder extends Seeder
{
    /**
     * Seed synthetic Informatics laboratory equipment catalog.
     */
    public function run(): void
    {
        $equipments = [
            [
                'code' => 'LAB-PRJ-001',
                'name' => 'Proyektor Epson EB-X500',
                'category' => 'Multimedia',
                'total_stock' => 3,
                'condition' => Equipment::CONDITION_BAIK,
            ],
            [
                'code' => 'LAB-CBL-002',
                'name' => 'Kabel HDMI 5 Meter',
                'category' => 'Aksesoris',
                'total_stock' => 10,
                'condition' => Equipment::CONDITION_BAIK,
            ],
            [
                'code' => 'LAB-NET-003',
                'name' => 'Router Mikrotik RB941',
                'category' => 'Jaringan',
                'total_stock' => 5,
                'condition' => Equipment::CONDITION_BAIK,
            ],
            [
                'code' => 'LAB-IOT-004',
                'name' => 'Modul Mikrokontroler ESP32',
                'category' => 'IoT & Embedded',
                'total_stock' => 12,
                'condition' => Equipment::CONDITION_BAIK,
            ],
            [
                'code' => 'LAB-IOT-005',
                'name' => 'Arduino Uno R3 Starter Kit',
                'category' => 'IoT & Embedded',
                'total_stock' => 8,
                'condition' => Equipment::CONDITION_RUSAK_RINGAN,
            ],
            [
                'code' => 'LAB-NET-006',
                'name' => 'Switch Gigabit 8-Port',
                'category' => 'Jaringan',
                'total_stock' => 4,
                'condition' => Equipment::CONDITION_BAIK,
            ],
            [
                'code' => 'LAB-MM-007',
                'name' => 'Webcam Logitech C920 HD',
                'category' => 'Multimedia',
                'total_stock' => 3,
                'condition' => Equipment::CONDITION_RUSAK_RINGAN,
            ],
            [
                'code' => 'LAB-NET-008',
                'name' => 'Crimping Tool RJ45',
                'category' => 'Jaringan',
                'total_stock' => 6,
                'condition' => Equipment::CONDITION_BAIK,
            ],
        ];

        foreach ($equipments as $equipmentData) {
            Equipment::updateOrCreate(
                ['code' => $equipmentData['code']],
                $equipmentData
            );
        }
    }
}
