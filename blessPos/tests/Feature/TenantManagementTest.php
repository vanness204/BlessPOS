<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\Foodcourt;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenantManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_employee_and_attendance_success_messages_render_once(): void
    {
        $this->seed();
        $tenantUser = User::where('email', 'tenant@blesspos.test')->firstOrFail();
        $employee = Employee::create([
            'tenant_id' => $tenantUser->tenant_id,
            'name' => 'Karyawan Flash',
            'position' => 'Kasir',
            'is_active' => true,
        ]);
        $this->actingAs($tenantUser);

        $this->post('/attendances', [
            'employee_id' => $employee->id,
            'attendance_date' => now()->toDateString(),
            'clock_in' => '09:00',
            'clock_out' => '17:00',
            'status' => 'present',
        ])->assertRedirect();
        $attendancePage = $this->get('/employees')->assertOk();
        $this->assertSame(
            1,
            substr_count($attendancePage->getContent(), 'Absensi berhasil disimpan.')
        );

        $this->post('/employees', [
            'name' => 'Karyawan Baru Flash',
            'position' => 'Kasir',
        ])->assertRedirect();
        $employeePage = $this->get('/employees')->assertOk();
        $this->assertSame(
            1,
            substr_count($employeePage->getContent(), 'Karyawan berhasil ditambahkan.')
        );
    }

    public function test_admin_can_deactivate_tenant_and_block_its_web_access(): void
    {
        $this->seed();
        $admin = User::where('email', 'admin@blesspos.test')->firstOrFail();
        $tenantUser = User::where('email', 'tenant@blesspos.test')->firstOrFail();
        $tenant = Tenant::findOrFail($tenantUser->tenant_id);

        $this->actingAs($admin)
            ->get('/tenants')
            ->assertOk()
            ->assertSee('Nonaktifkan');

        $this->patch(route('tenants.status', $tenant), ['is_active' => 0])
            ->assertRedirect()
            ->assertSessionHas('success', 'Tenant dinonaktifkan. Akun tenant tidak dapat masuk ke web atau API.');
        $this->assertDatabaseHas('tenants', [
            'id' => $tenant->id,
            'is_active' => false,
        ]);

        auth()->logout();
        $this->post('/login', [
            'email' => 'tenant@blesspos.test',
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->actingAs($tenantUser)
            ->get('/dashboard')
            ->assertRedirect(route('login'));

        $this->actingAs($admin)
            ->patch(route('tenants.status', $tenant), ['is_active' => 1])
            ->assertRedirect()
            ->assertSessionHas('success', 'Tenant berhasil diaktifkan.');
        auth()->logout();
        $this->post('/login', [
            'email' => 'tenant@blesspos.test',
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));
        $this->get('/dashboard')->assertOk();
    }

    public function test_foodcourt_admin_can_only_manage_tenants_in_its_foodcourt(): void
    {
        $this->seed();
        $admin = User::where('email', 'admin@blesspos.test')->firstOrFail();
        $roleId = Role::where('slug', 'foodcourt-owner-admin')->value('id');
        $foodcourtAdmin = User::create([
            'name' => 'Admin Foodcourt',
            'email' => 'foodcourt-admin@blesspos.test',
            'password' => 'password',
            'role_id' => $roleId,
            'foodcourt_id' => $admin->foodcourt_id,
            'is_active' => true,
        ]);
        $otherFoodcourt = Foodcourt::create([
            'name' => 'Foodcourt Lain',
            'slug' => 'foodcourt-lain',
            'is_active' => true,
        ]);
        $otherTenant = Tenant::create([
            'foodcourt_id' => $otherFoodcourt->id,
            'name' => 'Tenant Lain',
            'slug' => 'tenant-lain',
            'is_active' => true,
        ]);

        $this->actingAs($foodcourtAdmin)
            ->get('/tenants')
            ->assertOk()
            ->assertSee('Tenant Demo')
            ->assertDontSee('Tenant Lain');

        $this->patch(route('tenants.status', $otherTenant), ['is_active' => 0])
            ->assertNotFound();
        $this->assertDatabaseHas('tenants', [
            'id' => $otherTenant->id,
            'is_active' => true,
        ]);
    }
}
