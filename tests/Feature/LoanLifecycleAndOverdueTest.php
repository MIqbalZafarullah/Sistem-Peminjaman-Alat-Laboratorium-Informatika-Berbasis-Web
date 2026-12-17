<?php

namespace Tests\Feature;

use App\Models\Equipment;
use App\Models\Loan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoanLifecycleAndOverdueTest extends TestCase
{
    use RefreshDatabase;

    private function createEquipment(int $totalStock = 4): Equipment
    {
        return Equipment::create([
            'code' => 'LAB-NET-' . fake()->unique()->numerify('###'),
            'name' => 'Router Mikrotik RB941',
            'category' => 'Jaringan',
            'total_stock' => $totalStock,
            'condition' => Equipment::CONDITION_BAIK,
        ]);
    }

    public function test_complete_loan_lifecycle_from_submit_to_return_restores_stock(): void
    {
        $mahasiswa = User::factory()->create(['role' => User::ROLE_MAHASISWA]);
        $admin = User::factory()->admin()->create();
        $equipment = $this->createEquipment(totalStock: 2);

        $start = now()->toDateString();
        $end = now()->addDays(2)->toDateString();

        // 1. Mahasiswa submits loan request
        $this->actingAs($mahasiswa)->post(route('loans.store'), [
            'equipment_id' => $equipment->id,
            'quantity' => 2,
            'start_date' => $start,
            'end_date' => $end,
            'purpose' => 'Praktikum routing dan VLAN.',
        ])->assertRedirect(route('loans.index'));

        $loan = Loan::firstOrFail();
        $this->assertSame(Loan::STATUS_PENDING, $loan->status);

        // 2. Admin approves loan -> stock becomes 0 available
        $this->actingAs($admin)
            ->patch(route('admin.loans.approve', $loan))
            ->assertRedirect(route('admin.loans.index'));

        $this->assertSame(Loan::STATUS_APPROVED, $loan->fresh()->status);

        $this->actingAs($mahasiswa)->getJson(route('equipments.availability', [
            'equipment' => $equipment,
            'start_date' => $start,
            'end_date' => $end,
            'quantity' => 1,
        ]))
            ->assertOk()
            ->assertJsonPath('data.availability.available_stock', 0)
            ->assertJsonPath('data.availability.is_available', false);

        // 3. Admin marks loan returned -> status returned, returned_at populated, stock restored
        $this->actingAs($admin)
            ->patch(route('admin.loans.return', $loan))
            ->assertRedirect(route('admin.loans.index'));

        $loan->refresh();
        $this->assertSame(Loan::STATUS_RETURNED, $loan->status);
        $this->assertNotNull($loan->returned_at);

        $this->actingAs($mahasiswa)->getJson(route('equipments.availability', [
            'equipment' => $equipment,
            'start_date' => $start,
            'end_date' => $end,
            'quantity' => 2,
        ]))
            ->assertOk()
            ->assertJsonPath('data.availability.available_stock', 2)
            ->assertJsonPath('data.availability.is_available', true);
    }

    public function test_mahasiswa_can_cancel_pending_loan_but_cannot_cancel_approved_loan(): void
    {
        $mahasiswa = User::factory()->create(['role' => User::ROLE_MAHASISWA]);
        $equipment = $this->createEquipment(totalStock: 3);

        $pendingLoan = Loan::create([
            'user_id' => $mahasiswa->id,
            'equipment_id' => $equipment->id,
            'quantity' => 1,
            'start_date' => now()->addDay()->toDateString(),
            'end_date' => now()->addDays(2)->toDateString(),
            'status' => Loan::STATUS_PENDING,
            'purpose' => 'Pengajuan akan dibatalkan.',
        ]);

        $approvedLoan = Loan::create([
            'user_id' => $mahasiswa->id,
            'equipment_id' => $equipment->id,
            'quantity' => 1,
            'start_date' => now()->addDay()->toDateString(),
            'end_date' => now()->addDays(2)->toDateString(),
            'status' => Loan::STATUS_APPROVED,
            'purpose' => 'Pengajuan sudah disetujui.',
        ]);

        // Pending loan cancellation deletes record
        $this->actingAs($mahasiswa)
            ->post(route('loans.cancel', $pendingLoan))
            ->assertRedirect(route('loans.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('loans', ['id' => $pendingLoan->id]);

        // Approved loan cancellation rejected
        $this->actingAs($mahasiswa)
            ->post(route('loans.cancel', $approvedLoan))
            ->assertSessionHasErrors('status');

        $this->assertDatabaseHas('loans', [
            'id' => $approvedLoan->id,
            'status' => Loan::STATUS_APPROVED,
        ]);
    }

    public function test_admin_can_reject_pending_loan_and_invalid_state_transitions_are_blocked(): void
    {
        $mahasiswa = User::factory()->create(['role' => User::ROLE_MAHASISWA]);
        $admin = User::factory()->admin()->create();
        $equipment = $this->createEquipment(totalStock: 3);

        $loan = Loan::create([
            'user_id' => $mahasiswa->id,
            'equipment_id' => $equipment->id,
            'quantity' => 1,
            'start_date' => now()->addDay()->toDateString(),
            'end_date' => now()->addDays(2)->toDateString(),
            'status' => Loan::STATUS_PENDING,
            'purpose' => 'Pengajuan di luar jam lab.',
        ]);

        // Cannot mark pending loan as returned
        $this->actingAs($admin)
            ->patch(route('admin.loans.return', $loan))
            ->assertSessionHasErrors('status');

        // Reject pending loan
        $this->actingAs($admin)
            ->patch(route('admin.loans.reject', $loan))
            ->assertRedirect(route('admin.loans.index'))
            ->assertSessionHas('success');

        $this->assertSame(Loan::STATUS_REJECTED, $loan->fresh()->status);

        // Cannot approve an already rejected loan
        $this->actingAs($admin)
            ->patch(route('admin.loans.approve', $loan))
            ->assertSessionHasErrors('status');
    }

    public function test_overdue_monitoring_flags_late_approved_loans_and_clears_after_return(): void
    {
        $mahasiswa = User::factory()->create(['role' => User::ROLE_MAHASISWA]);
        $admin = User::factory()->admin()->create();
        $equipment = $this->createEquipment(totalStock: 5);

        // Overdue loan: end_date 3 days ago, still approved & not returned
        $overdueLoan = Loan::create([
            'user_id' => $mahasiswa->id,
            'equipment_id' => $equipment->id,
            'quantity' => 2,
            'start_date' => now()->subDays(6)->toDateString(),
            'end_date' => now()->subDays(3)->toDateString(),
            'status' => Loan::STATUS_APPROVED,
            'purpose' => 'Praktikum jaringan yang belum dikembalikan.',
            'returned_at' => null,
        ]);

        // Active (not overdue) loan: end_date tomorrow
        $activeLoan = Loan::create([
            'user_id' => $mahasiswa->id,
            'equipment_id' => $equipment->id,
            'quantity' => 1,
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDay()->toDateString(),
            'status' => Loan::STATUS_APPROVED,
            'purpose' => 'Praktikum aktif.',
            'returned_at' => null,
        ]);

        // Computed attributes on model
        $this->assertTrue($overdueLoan->is_overdue);
        $this->assertSame(3, $overdueLoan->overdue_days);
        $this->assertFalse($activeLoan->is_overdue);
        $this->assertSame(0, $activeLoan->overdue_days);

        // Admin overdue endpoint returns only overdueLoan
        $this->actingAs($admin)
            ->getJson(route('admin.loans.overdue'))
            ->assertOk()
            ->assertJsonCount(1, 'data.loans.data')
            ->assertJsonPath('data.loans.data.0.id', $overdueLoan->id)
            ->assertJsonPath('data.loans.data.0.is_overdue', true)
            ->assertJsonPath('data.loans.data.0.overdue_days', 3);

        // Mark returned -> no longer overdue
        $this->actingAs($admin)
            ->patch(route('admin.loans.return', $overdueLoan))
            ->assertRedirect(route('admin.loans.index'));

        $this->assertFalse($overdueLoan->fresh()->is_overdue);

        $this->actingAs($admin)
            ->getJson(route('admin.loans.overdue'))
            ->assertOk()
            ->assertJsonCount(0, 'data.loans.data');
    }
}
