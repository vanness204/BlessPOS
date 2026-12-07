<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SubscriptionPlansTest extends TestCase
{
    use RefreshDatabase;

    public function test_admins_can_create_and_update_global_subscription_plans(): void
    {
        $this->seed();
        $superAdmin = User::where('email', 'admin@blesspos.test')->firstOrFail();
        $this->actingAs($superAdmin)
            ->get('/subscription-plans')
            ->assertOk()
            ->assertSee('Paket Langganan')
            ->assertSee('Bless POS All in One');

        $this->post('/subscription-plans', [
            'name' => 'Paket Bulanan',
            'description' => 'Paket untuk tenant baru.',
            'price' => 150000,
            'billing_period' => 'monthly',
            'features' => "Kasir POS\nLaporan",
            'is_active' => 1,
        ])->assertRedirect();

        $plan = SubscriptionPlan::where('name', 'Paket Bulanan')->firstOrFail();
        $this->assertSame(['Kasir POS', 'Laporan'], $plan->features);
        $this->get('/subscription')
            ->assertOk()
            ->assertSee('Paket Bulanan')
            ->assertSee('150.000');

        $foodcourtAdmin = User::create([
            'name' => 'Admin Foodcourt',
            'email' => 'foodcourt-admin@blesspos.test',
            'password' => 'password',
            'role_id' => Role::where('slug', 'foodcourt-owner-admin')->value('id'),
            'foodcourt_id' => $superAdmin->foodcourt_id,
            'is_active' => true,
        ]);
        $this->actingAs($foodcourtAdmin)
            ->put('/subscription-plans/'.$plan->id, [
                'name' => 'Paket Bulanan Plus',
                'description' => 'Paket diperbarui.',
                'price' => 200000,
                'billing_period' => 'monthly',
                'features' => "Kasir POS\nLaporan\nDukungan",
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('subscription_plans', [
            'id' => $plan->id,
            'name' => 'Paket Bulanan Plus',
            'price' => 200000,
            'is_active' => false,
        ]);
        $this->get('/subscription')
            ->assertOk()
            ->assertDontSee('Paket Bulanan Plus');
    }

    public function test_tenant_owner_cannot_manage_global_subscription_plans(): void
    {
        $this->seed();
        $tenantOwner = User::where('email', 'tenant@blesspos.test')->firstOrFail();

        $this->actingAs($tenantOwner)
            ->get('/subscription-plans')
            ->assertForbidden();
    }
}
