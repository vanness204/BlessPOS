<?php

namespace Tests\Feature;

use App\Models\Foodcourt;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CustomerManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_tenant_can_create_and_toggle_its_customers(): void
    {
        $this->seed();
        $tenantUser = User::where('email', 'tenant@blesspos.test')->firstOrFail();
        $this->actingAs($tenantUser);

        $this->get('/crm')
            ->assertOk()
            ->assertSee('Tambah Pelanggan');
        $this->post(route('crm.customers.store'), [
            'name' => 'Pelanggan Website',
            'phone' => '08123456789',
            'email' => 'pelanggan@blesspos.test',
            'address' => 'Palembang',
        ])->assertRedirect()
            ->assertSessionHas('success', 'Pelanggan berhasil ditambahkan.');
        $crmPage = $this->get('/crm')->assertOk();
        $this->assertSame(
            1,
            substr_count($crmPage->getContent(), 'Pelanggan berhasil ditambahkan.')
        );

        $customerId = DB::table('customers')
            ->where('tenant_id', $tenantUser->tenant_id)
            ->where('email', 'pelanggan@blesspos.test')
            ->value('id');
        $this->assertDatabaseHas('customers', [
            'id' => $customerId,
            'tenant_id' => $tenantUser->tenant_id,
            'is_active' => true,
        ]);

        $this->patch(route('crm.customers.status', $customerId), ['is_active' => false])
            ->assertRedirect()
            ->assertSessionHas('success', 'Pelanggan dinonaktifkan.');
        $this->assertDatabaseHas('customers', [
            'id' => $customerId,
            'is_active' => false,
        ]);
    }

    public function test_tenant_cannot_change_another_tenants_customer(): void
    {
        $this->seed();
        $tenantUser = User::where('email', 'tenant@blesspos.test')->firstOrFail();
        $foodcourt = Foodcourt::create([
            'name' => 'Foodcourt CRM Lain',
            'slug' => 'foodcourt-crm-lain',
            'is_active' => true,
        ]);
        $otherTenant = Tenant::create([
            'foodcourt_id' => $foodcourt->id,
            'name' => 'Tenant CRM Lain',
            'slug' => 'tenant-crm-lain',
            'is_active' => true,
        ]);
        $customerId = DB::table('customers')->insertGetId([
            'tenant_id' => $otherTenant->id,
            'name' => 'Pelanggan Rahasia',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($tenantUser)
            ->patch(route('crm.customers.status', $customerId), ['is_active' => false])
            ->assertNotFound();
        $this->assertDatabaseHas('customers', [
            'id' => $customerId,
            'is_active' => true,
        ]);
    }
}
