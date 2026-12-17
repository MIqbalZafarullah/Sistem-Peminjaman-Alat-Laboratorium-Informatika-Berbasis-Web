<?php

namespace Tests\Feature;

use App\Models\Equipment;
use App\Models\Loan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoanAvailabilityAndConflictTest extends TestCase
{
    use RefreshDatabase;

    private function createEquipment(int $totalStock = 3): Equipment
    {
        return Equipment::create([
            'code' => 'LAB-PRJ-' . fake()->unique()->numerify('###'),
            'name' => 'Proyektor Epson EB-X500',
            'category' => 'Multimedia',
            'total_stock' => $totalStock,
            'condition' => Equipment::CONDITION_BAIK,
        ]);
    }

    public function test_availability_counts_only_overlapping_approved_loans(): void
    {
        $mahasiswa = User::factory()->create(['role' => User::ROLE_MAHASISWA]);
        $equipment = $this->createEquipment(totalStock: 5);

        $start = now()->addDays(2)->toDateString();
        $end = now()->addDays(4)->toDateString();

        // Approved & overlapping -> counts (2 units)
        Loan::create([
            'user_id' => $mahasiswa->id,
            'equipment_id' => $equipment->id,
            'quantity' => 2,
            'start_date' => now()->addDays(1)->toDateString(),
            'end_date' => now()->addDays(3)->toDateString(),
            'status' => Loan::STATUS_APPROVED,
            'purpose' => 'Peminjaman approved overlapping.',
        ]);

        // Pending & overlapping -> should NOT reduce available stock
        Loan::create([
            'user_id' => $mahasiswa->id,
            'equipment_id' => $equipment->id,
            'quantity' => 2,
            'start_date' => $start,
            'end_date' => $end,
            'status' => Loan::STATUS_PENDING,
            'purpose' => 'Peminjaman pending.',
        ]);

        // Rejected & overlapping -> should NOT reduce available stock
        Loan::create([
            'user_id' => $mahasiswa->id,
            'equipment_id' => $equipment->id,
            'quantity' => 1,
            'start_date' => $start,
            'end_date' => $end,
            'status' => Loan::STATUS_REJECTED,
            'purpose' => 'Peminjaman ditolak.',
        ]);

        // Returned & overlapping -> should NOT reduce available stock
        Loan::create([
            'user_id' => $mahasiswa->id,
            'equipment_id' => $equipment->id,
            'quantity' => 1,
            'start_date' => $start,
            'end_date' => $end,
            'status' => Loan::STATUS_RETURNED,
            'purpose' => 'Peminjaman sudah dikembalikan.',
            'returned_at' => now(),
        ]);

        $response = $this->actingAs($mahasiswa)->getJson(route('equipments.availability', [
            'equipment' => $equipment,
            'start_date' => $start,
            'end_date' => $end,
            'quantity' => 3,
        ]));

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.availability.total_stock', 5)
            ->assertJsonPath('data.availability.booked_stock', 2)
            ->assertJsonPath('data.availability.available_stock', 3)
            ->assertJsonPath('data.availability.is_available', true);
    }

    public function test_sweep_line_computes_peak_concurrent_booked_stock_accurately(): void
    {
        $mahasiswa = User::factory()->create(['role' => User::ROLE_MAHASISWA]);
        $equipment = $this->createEquipment(totalStock: 3);

        // Sequential non-overlapping bookings inside [day+1 .. day+6]:
        // Booking A: day+1 .. day+3 (qty 2)
        Loan::create([
            'user_id' => $mahasiswa->id,
            'equipment_id' => $equipment->id,
            'quantity' => 2,
            'start_date' => now()->addDays(1)->toDateString(),
            'end_date' => now()->addDays(3)->toDateString(),
            'status' => Loan::STATUS_APPROVED,
            'purpose' => 'Booking tahap pertama.',
        ]);

        // Booking B: day+4 .. day+6 (qty 2) — does NOT overlap Booking A
        Loan::create([
            'user_id' => $mahasiswa->id,
            'equipment_id' => $equipment->id,
            'quantity' => 2,
            'start_date' => now()->addDays(4)->toDateString(),
            'end_date' => now()->addDays(6)->toDateString(),
            'status' => Loan::STATUS_APPROVED,
            'purpose' => 'Booking tahap kedua.',
        ]);

        // Peak concurrent across [day+1 .. day+6] should be 2 (not 4), leaving 1 unit available
        $this->actingAs($mahasiswa)->getJson(route('equipments.availability', [
            'equipment' => $equipment,
            'start_date' => now()->addDays(1)->toDateString(),
            'end_date' => now()->addDays(6)->toDateString(),
            'quantity' => 1,
        ]))
            ->assertOk()
            ->assertJsonPath('data.availability.booked_stock', 2)
            ->assertJsonPath('data.availability.available_stock', 1)
            ->assertJsonPath('data.availability.is_available', true);

        // Requesting 2 units across the same window must be rejected
        $this->actingAs($mahasiswa)->post(route('loans.store'), [
            'equipment_id' => $equipment->id,
            'quantity' => 2,
            'start_date' => now()->addDays(1)->toDateString(),
            'end_date' => now()->addDays(6)->toDateString(),
            'purpose' => 'Pengajuan melebihi sisa stok puncak.',
        ])->assertSessionHasErrors('quantity');
    }

    public function test_future_non_overlapping_booking_succeeds_even_when_current_stock_is_fully_booked(): void
    {
        $mahasiswa1 = User::factory()->create(['role' => User::ROLE_MAHASISWA]);
        $mahasiswa2 = User::factory()->create(['role' => User::ROLE_MAHASISWA]);
        $equipment = $this->createEquipment(totalStock: 2);

        // All 2 units booked today .. +2 days
        Loan::create([
            'user_id' => $mahasiswa1->id,
            'equipment_id' => $equipment->id,
            'quantity' => 2,
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(2)->toDateString(),
            'status' => Loan::STATUS_APPROVED,
            'purpose' => 'Pemakaian penuh hari ini.',
        ]);

        // Booking for future dates (+5 .. +7 days) succeeds
        $response = $this->actingAs($mahasiswa2)->post(route('loans.store'), [
            'equipment_id' => $equipment->id,
            'quantity' => 2,
            'start_date' => now()->addDays(5)->toDateString(),
            'end_date' => now()->addDays(7)->toDateString(),
            'purpose' => 'Booking jadwal minggu depan.',
        ]);

        $response->assertRedirect(route('loans.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('loans', [
            'user_id' => $mahasiswa2->id,
            'equipment_id' => $equipment->id,
            'quantity' => 2,
            'status' => Loan::STATUS_PENDING,
        ]);
    }

    public function test_admin_approval_prevents_overbooking_between_competing_pending_requests(): void
    {
        $admin = User::factory()->admin()->create();
        $mahasiswa1 = User::factory()->create(['role' => User::ROLE_MAHASISWA]);
        $mahasiswa2 = User::factory()->create(['role' => User::ROLE_MAHASISWA]);
        $equipment = $this->createEquipment(totalStock: 3);

        $start = now()->addDays(1)->toDateString();
        $end = now()->addDays(3)->toDateString();

        // Both students submit valid pending requests (each wants 2 of 3 units)
        $this->actingAs($mahasiswa1)->post(route('loans.store'), [
            'equipment_id' => $equipment->id,
            'quantity' => 2,
            'start_date' => $start,
            'end_date' => $end,
            'purpose' => 'Pengajuan mahasiswa pertama.',
        ])->assertRedirect(route('loans.index'));

        $this->actingAs($mahasiswa2)->post(route('loans.store'), [
            'equipment_id' => $equipment->id,
            'quantity' => 2,
            'start_date' => $start,
            'end_date' => $end,
            'purpose' => 'Pengajuan mahasiswa kedua.',
        ])->assertRedirect(route('loans.index'));

        $loan1 = Loan::where('user_id', $mahasiswa1->id)->firstOrFail();
        $loan2 = Loan::where('user_id', $mahasiswa2->id)->firstOrFail();

        // Admin approves first loan -> succeeds (2 of 3 booked)
        $this->actingAs($admin)
            ->patch(route('admin.loans.approve', $loan1))
            ->assertRedirect(route('admin.loans.index'))
            ->assertSessionHas('success');

        $this->assertEquals(Loan::STATUS_APPROVED, $loan1->fresh()->status);

        // Admin tries to approve second overlapping loan (needs 2, only 1 left) -> blocked
        $this->actingAs($admin)
            ->patch(route('admin.loans.approve', $loan2))
            ->assertSessionHasErrors('quantity');

        $this->assertEquals(Loan::STATUS_PENDING, $loan2->fresh()->status);
    }

    public function test_loan_submission_validates_dates_and_quantity(): void
    {
        $mahasiswa = User::factory()->create(['role' => User::ROLE_MAHASISWA]);
        $equipment = $this->createEquipment(totalStock: 3);

        // Past start_date and end_date before start_date rejected
        $this->actingAs($mahasiswa)->post(route('loans.store'), [
            'equipment_id' => $equipment->id,
            'quantity' => 0,
            'start_date' => now()->subDay()->toDateString(),
            'end_date' => now()->subDays(2)->toDateString(),
            'purpose' => 'ab',
        ])->assertSessionHasErrors(['quantity', 'start_date', 'end_date', 'purpose']);
    }

    public function test_overdue_unreturned_loan_reduces_todays_available_stock_until_returned(): void
    {
        $admin = User::factory()->admin()->create();
        $mahasiswa = User::factory()->create(['role' => User::ROLE_MAHASISWA]);
        $equipment = $this->createEquipment(totalStock: 5);

        $overdueLoan = Loan::create([
            'user_id' => $mahasiswa->id,
            'equipment_id' => $equipment->id,
            'quantity' => 2,
            'start_date' => now()->subDays(5)->toDateString(),
            'end_date' => now()->subDays(2)->toDateString(),
            'status' => Loan::STATUS_APPROVED,
            'purpose' => 'Pinjaman terlambat yang belum dikembalikan.',
            'returned_at' => null,
        ]);

        // Today: 2 overdue units still physically out -> only 3 available
        $this->actingAs($mahasiswa)->getJson(route('equipments.availability', [
            'equipment' => $equipment,
            'start_date' => now()->toDateString(),
            'end_date' => now()->toDateString(),
            'quantity' => 4,
        ]))
            ->assertOk()
            ->assertJsonPath('data.availability.booked_stock', 2)
            ->assertJsonPath('data.availability.available_stock', 3)
            ->assertJsonPath('data.availability.is_available', false);

        // Future non-today booking (+3 .. +5 days) remains open
        $this->actingAs($mahasiswa)->getJson(route('equipments.availability', [
            'equipment' => $equipment,
            'start_date' => now()->addDays(3)->toDateString(),
            'end_date' => now()->addDays(5)->toDateString(),
            'quantity' => 5,
        ]))
            ->assertOk()
            ->assertJsonPath('data.availability.booked_stock', 0)
            ->assertJsonPath('data.availability.available_stock', 5)
            ->assertJsonPath('data.availability.is_available', true);

        // Once returned by admin, today's stock immediately returns to 5
        $this->actingAs($admin)->patch(route('admin.loans.return', $overdueLoan));

        $this->actingAs($mahasiswa)->getJson(route('equipments.availability', [
            'equipment' => $equipment,
            'start_date' => now()->toDateString(),
            'end_date' => now()->toDateString(),
            'quantity' => 5,
        ]))
            ->assertOk()
            ->assertJsonPath('data.availability.booked_stock', 0)
            ->assertJsonPath('data.availability.available_stock', 5)
            ->assertJsonPath('data.availability.is_available', true);
    }
}
