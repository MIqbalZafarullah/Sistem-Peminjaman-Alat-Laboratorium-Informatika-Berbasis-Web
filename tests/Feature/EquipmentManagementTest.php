<?php

namespace Tests\Feature;

use App\Models\Equipment;
use App\Models\Loan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EquipmentManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_perform_full_crud_on_equipment_without_loans(): void
    {
        $admin = User::factory()->admin()->create();

        // Create
        $this->actingAs($admin)->post(route('admin.equipments.store'), [
            'code' => 'LAB-IOT-101',
            'name' => 'Raspberry Pi 5 8GB',
            'category' => 'IoT & Embedded',
            'total_stock' => 6,
            'condition' => Equipment::CONDITION_BAIK,
        ])
            ->assertRedirect(route('admin.equipments.index'))
            ->assertSessionHas('success');

        $equipment = Equipment::where('code', 'LAB-IOT-101')->firstOrFail();

        // Read & filter via catalog
        $this->actingAs($admin)
            ->getJson(route('admin.equipments.index', ['search' => 'Raspberry', 'category' => 'IoT & Embedded']))
            ->assertOk()
            ->assertJsonCount(1, 'data.equipments.data')
            ->assertJsonPath('data.equipments.data.0.code', 'LAB-IOT-101');

        // Update (keeping same unique code should succeed)
        $this->actingAs($admin)->put(route('admin.equipments.update', $equipment), [
            'code' => 'LAB-IOT-101',
            'name' => 'Raspberry Pi 5 8GB Kit',
            'category' => 'IoT & Embedded',
            'total_stock' => 8,
            'condition' => Equipment::CONDITION_RUSAK_RINGAN,
        ])
            ->assertRedirect(route('admin.equipments.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('equipments', [
            'id' => $equipment->id,
            'name' => 'Raspberry Pi 5 8GB Kit',
            'total_stock' => 8,
            'condition' => Equipment::CONDITION_RUSAK_RINGAN,
        ]);

        // Delete (allowed when no loan history exists)
        $this->actingAs($admin)
            ->delete(route('admin.equipments.destroy', $equipment))
            ->assertRedirect(route('admin.equipments.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('equipments', ['id' => $equipment->id]);
    }

    public function test_admin_cannot_delete_equipment_that_has_loan_history(): void
    {
        $admin = User::factory()->admin()->create();
        $mahasiswa = User::factory()->create(['role' => User::ROLE_MAHASISWA]);

        $equipment = Equipment::create([
            'code' => 'LAB-MM-201',
            'name' => 'Webcam Logitech C920',
            'category' => 'Multimedia',
            'total_stock' => 3,
            'condition' => Equipment::CONDITION_BAIK,
        ]);

        Loan::create([
            'user_id' => $mahasiswa->id,
            'equipment_id' => $equipment->id,
            'quantity' => 1,
            'start_date' => now()->addDay()->toDateString(),
            'end_date' => now()->addDays(2)->toDateString(),
            'status' => Loan::STATUS_PENDING,
            'purpose' => 'Dokumentasi praktikum.',
        ]);

        $this->actingAs($admin)
            ->deleteJson(route('admin.equipments.destroy', $equipment))
            ->assertUnprocessable()
            ->assertJsonPath('success', false);

        $this->assertDatabaseHas('equipments', ['id' => $equipment->id]);
    }

    public function test_equipment_creation_rejects_duplicate_code_and_invalid_condition(): void
    {
        $admin = User::factory()->admin()->create();

        Equipment::create([
            'code' => 'LAB-DUP-001',
            'name' => 'Kabel HDMI 5m',
            'category' => 'Aksesoris',
            'total_stock' => 5,
            'condition' => Equipment::CONDITION_BAIK,
        ]);

        $this->actingAs($admin)->post(route('admin.equipments.store'), [
            'code' => 'LAB-DUP-001',
            'name' => 'Kabel HDMI Duplikat',
            'category' => 'Aksesoris',
            'total_stock' => -1,
            'condition' => 'rusak_berat',
        ])->assertSessionHasErrors(['code', 'total_stock', 'condition']);
    }
}
