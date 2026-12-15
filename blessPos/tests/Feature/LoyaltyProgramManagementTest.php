<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class LoyaltyProgramManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_loyalty_program_can_be_edited_and_deactivated_from_its_actions(): void
    {
        $this->seed();
        $user = User::where('email', 'tenant@blesspos.test')->firstOrFail();
        $this->actingAs($user);

        $this->post(route('loyalty.store'), [
            'name' => 'Program Awal',
            'spend_amount' => 10000,
            'points_earned' => 1,
            'reward_points' => 100,
            'reward_amount' => 5000,
        ])->assertRedirect()->assertSessionHas('success', 'Program loyalitas berhasil ditambahkan.');
        $programId = DB::table('loyalty_programs')
            ->where('tenant_id', $user->tenant_id)
            ->value('id');

        $this->get(route('loyalty.index'))
            ->assertOk()
            ->assertSee('Edit')
            ->assertSee('Nonaktifkan');
        $this->put(route('loyalty.update', $programId), [
            'name' => 'Program Diperbarui',
            'spend_amount' => 20000,
            'points_earned' => 2,
            'reward_points' => 50,
            'reward_amount' => 6000,
        ])->assertRedirect()->assertSessionHas('success', 'Program loyalitas berhasil diperbarui.');
        $this->assertDatabaseHas('loyalty_programs', [
            'id' => $programId,
            'name' => 'Program Diperbarui',
            'spend_amount' => 20000,
        ]);

        $this->patch(route('loyalty.status', $programId), ['is_active' => 0])
            ->assertRedirect()
            ->assertSessionHas('success', 'Program loyalitas dinonaktifkan.');
        $this->assertDatabaseHas('loyalty_programs', ['id' => $programId, 'is_active' => false]);
        $this->get(route('loyalty.index'))->assertOk()->assertSee('Aktifkan');
    }

    public function test_user_cannot_edit_or_deactivate_another_tenants_loyalty_program(): void
    {
        $this->seed();
        $user = User::where('email', 'tenant@blesspos.test')->firstOrFail();
        $otherTenantId = DB::table('tenants')->insertGetId([
            'foodcourt_id' => $user->foodcourt_id,
            'name' => 'Tenant Program Lain',
            'slug' => 'tenant-program-lain',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $programId = DB::table('loyalty_programs')->insertGetId([
            'tenant_id' => $otherTenantId,
            'name' => 'Program Privat',
            'spend_amount' => 10000,
            'points_earned' => 1,
            'reward_points' => 100,
            'reward_amount' => 5000,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($user)
            ->put(route('loyalty.update', $programId), [
                'name' => 'Diubah',
                'spend_amount' => 10000,
                'points_earned' => 1,
                'reward_points' => 100,
                'reward_amount' => 5000,
            ])
            ->assertNotFound();
        $this->patch(route('loyalty.status', $programId), ['is_active' => 0])
            ->assertNotFound();
        $this->assertDatabaseHas('loyalty_programs', ['id' => $programId, 'name' => 'Program Privat', 'is_active' => true]);
    }
}
