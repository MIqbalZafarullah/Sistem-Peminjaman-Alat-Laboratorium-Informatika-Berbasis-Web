<?php

namespace Tests\Feature;

use App\Models\Equipment;
use App\Models\Loan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthAndAccessControlTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_register_and_role_is_enforced_as_mahasiswa(): void
    {
        $response = $this->post(route('register.store'), [
            'name' => 'Budi Santoso',
            'npm_or_nip' => 'G1A024099',
            'email' => 'budi@labpinjam.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            // Attempt privilege escalation via request payload
            'role' => User::ROLE_ADMIN,
        ]);

        $response->assertRedirect(route('equipments.index'));
        $this->assertAuthenticated();

        $this->assertDatabaseHas('users', [
            'email' => 'budi@labpinjam.test',
            'npm_or_nip' => 'G1A024099',
            'role' => User::ROLE_MAHASISWA,
        ]);
    }

    public function test_login_redirects_according_to_role_and_rejects_invalid_credentials(): void
    {
        $mahasiswa = User::factory()->create([
            'email' => 'mhs@labpinjam.test',
            'role' => User::ROLE_MAHASISWA,
        ]);

        $admin = User::factory()->admin()->create([
            'email' => 'admin@labpinjam.test',
        ]);

        // Invalid password rejected
        $this->post(route('login.attempt'), [
            'email' => $mahasiswa->email,
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();

        // Mahasiswa redirected to equipment catalog
        $this->post(route('login.attempt'), [
            'email' => $mahasiswa->email,
            'password' => 'password',
        ])->assertRedirect(route('equipments.index'));
        $this->assertAuthenticatedAs($mahasiswa);

        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();

        // Admin redirected to admin loans dashboard
        $this->post(route('login.attempt'), [
            'email' => $admin->email,
            'password' => 'password',
        ])->assertRedirect(route('admin.loans.index'));
        $this->assertAuthenticatedAs($admin);
    }

    public function test_role_based_access_control_blocks_unauthorized_routes(): void
    {
        $mahasiswa = User::factory()->create(['role' => User::ROLE_MAHASISWA]);
        $admin = User::factory()->admin()->create();

        $equipment = Equipment::create([
            'code' => 'LAB-TST-001',
            'name' => 'Proyektor Uji',
            'category' => 'Multimedia',
            'total_stock' => 2,
            'condition' => Equipment::CONDITION_BAIK,
        ]);

        // Unauthenticated users redirected to login
        $this->get(route('equipments.index'))->assertRedirect(route('login'));
        $this->get(route('admin.loans.index'))->assertRedirect(route('login'));

        // Mahasiswa cannot access admin routes
        $this->actingAs($mahasiswa)
            ->get(route('admin.loans.index'))
            ->assertForbidden();

        $this->actingAs($mahasiswa)
            ->post(route('admin.equipments.store'), [
                'code' => 'LAB-NEW-999',
                'name' => 'Alat Ilegal',
                'category' => 'Jaringan',
                'total_stock' => 1,
                'condition' => Equipment::CONDITION_BAIK,
            ])
            ->assertForbidden();

        // Admin cannot access student-only loan submission routes
        $this->actingAs($admin)
            ->get(route('loans.create'))
            ->assertForbidden();

        $this->actingAs($admin)
            ->post(route('loans.store'), [
                'equipment_id' => $equipment->id,
                'quantity' => 1,
                'start_date' => now()->addDay()->toDateString(),
                'end_date' => now()->addDays(2)->toDateString(),
                'purpose' => 'Pengujian kontrol akses admin.',
            ])
            ->assertForbidden();
    }

    public function test_mahasiswa_cannot_view_or_cancel_another_students_loan(): void
    {
        $owner = User::factory()->create(['role' => User::ROLE_MAHASISWA]);
        $otherStudent = User::factory()->create(['role' => User::ROLE_MAHASISWA]);

        $equipment = Equipment::create([
            'code' => 'LAB-OWN-001',
            'name' => 'Switch 8-Port',
            'category' => 'Jaringan',
            'total_stock' => 3,
            'condition' => Equipment::CONDITION_BAIK,
        ]);

        $loan = Loan::create([
            'user_id' => $owner->id,
            'equipment_id' => $equipment->id,
            'quantity' => 1,
            'start_date' => now()->addDay()->toDateString(),
            'end_date' => now()->addDays(2)->toDateString(),
            'status' => Loan::STATUS_PENDING,
            'purpose' => 'Praktikum jaringan komputer.',
        ]);

        $this->actingAs($otherStudent)
            ->get(route('loans.show', $loan))
            ->assertForbidden();

        $this->actingAs($otherStudent)
            ->post(route('loans.cancel', $loan))
            ->assertForbidden();

        $this->assertDatabaseHas('loans', ['id' => $loan->id]);
    }

    public function test_sanctum_api_authentication_flow_works(): void
    {
        $mahasiswa = User::factory()->create([
            'email' => 'api-mhs@labpinjam.test',
            'role' => User::ROLE_MAHASISWA,
        ]);

        $loginResponse = $this->postJson('/api/login', [
            'email' => $mahasiswa->email,
            'password' => 'password',
        ]);

        $loginResponse->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonPath('data.user.email', $mahasiswa->email);

        $token = $loginResponse->json('data.token');

        $this->withToken($token)
            ->getJson('/api/me')
            ->assertOk()
            ->assertJsonPath('data.user.id', $mahasiswa->id);

        // Role middleware also returns JSON 403 on API routes
        $this->withToken($token)
            ->getJson('/api/admin/loans')
            ->assertForbidden()
            ->assertJsonPath('success', false);

        $this->withToken($token)
            ->postJson('/api/logout')
            ->assertOk()
            ->assertJsonPath('success', true);
    }
}
