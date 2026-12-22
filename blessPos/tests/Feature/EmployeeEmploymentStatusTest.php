<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\Foodcourt;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmployeeEmploymentStatusTest extends TestCase
{
    use RefreshDatabase;

    public function test_tenant_owner_can_create_supervisor_and_supervisor_can_update_employment_details(): void
    {
        $this->seed();
        $tenantOwner = User::where('email', 'tenant@blesspos.test')->firstOrFail();
        $employee = Employee::create([
            'tenant_id' => $tenantOwner->tenant_id,
            'name' => 'Karyawan Uji',
            'position' => 'Kasir',
            'hire_date' => today()->subDays(30),
            'employment_status' => 'newbie',
            'is_active' => true,
        ]);

        $this->actingAs($tenantOwner)
            ->post(route('account-users.store'), [
                'name' => 'SPV Tenant',
                'username' => 'spv-tenant',
                'email' => 'spv@blesspos.test',
                'password' => 'new-password',
                'password_confirmation' => 'new-password',
                'account_role' => 'tenant-supervisor',
            ])
            ->assertRedirect();

        $supervisor = User::where('email', 'spv@blesspos.test')->firstOrFail();
        $this->assertSame('tenant-supervisor', $supervisor->role->slug);
        $this->assertSame($tenantOwner->tenant_id, $supervisor->tenant_id);

        $this->actingAs($supervisor)
            ->get(route('employees.index'))
            ->assertOk()
            ->assertSee('Mulai Kerja')
            ->assertSee('Terakhir Kerja')
            ->assertSee('Status Kepegawaian')
            ->assertSee('Simpan status')
            ->assertDontSee('PIN Mobile')
            ->assertDontSee('Catat Absensi');

        $this->get(route('dashboard'))->assertRedirect(route('employees.index'));

        $this->patch(route('employees.employment-status', $employee), [
            'employment_status' => 'contract',
            'last_working_date' => today()->toDateString(),
        ])->assertRedirect();

        $this->assertDatabaseHas('employees', [
            'id' => $employee->id,
            'employment_status' => 'contract',
        ]);
        $this->assertSame(
            today()->toDateString(),
            Employee::findOrFail($employee->id)->last_working_date->toDateString()
        );
        $this->get(route('products.index'))->assertForbidden();
        $this->post(route('employees.store'), [])->assertForbidden();
        $this->patch(route('employees.status', $employee), ['is_active' => false])->assertForbidden();
    }

    public function test_employment_status_cannot_be_changed_by_other_roles_or_for_another_tenant(): void
    {
        $this->seed();
        $tenantOwner = User::where('email', 'tenant@blesspos.test')->firstOrFail();
        $employee = Employee::create([
            'tenant_id' => $tenantOwner->tenant_id,
            'name' => 'Karyawan Uji',
            'position' => 'Kasir',
            'employment_status' => 'newbie',
            'is_active' => true,
        ]);
        $manager = User::create([
            'name' => 'Manager Uji',
            'email' => 'manager@blesspos.test',
            'password' => 'password',
            'role_id' => Role::where('slug', 'manager')->value('id'),
            'foodcourt_id' => $tenantOwner->foodcourt_id,
            'tenant_id' => $tenantOwner->tenant_id,
            'is_active' => true,
        ]);
        $supervisor = User::create([
            'name' => 'Supervisor Uji',
            'email' => 'supervisor-uji@blesspos.test',
            'password' => 'password',
            'role_id' => Role::where('slug', 'tenant-supervisor')->value('id'),
            'foodcourt_id' => $tenantOwner->foodcourt_id,
            'tenant_id' => $tenantOwner->tenant_id,
            'is_active' => true,
        ]);

        $this->actingAs($manager)
            ->patch(route('employees.employment-status', $employee), ['employment_status' => 'permanent'])
            ->assertForbidden();

        $this->actingAs($tenantOwner)
            ->patch(route('employees.employment-status', $employee), ['employment_status' => 'permanent'])
            ->assertRedirect();
        $this->assertDatabaseHas('employees', [
            'id' => $employee->id,
            'employment_status' => 'permanent',
        ]);

        $otherFoodcourt = Foodcourt::create([
            'name' => 'Foodcourt Lain',
            'slug' => 'foodcourt-lain-status',
            'is_active' => true,
        ]);
        $otherTenant = Tenant::create([
            'foodcourt_id' => $otherFoodcourt->id,
            'name' => 'Tenant Lain',
            'slug' => 'tenant-lain-status',
            'is_active' => true,
        ]);
        $otherEmployee = Employee::create([
            'tenant_id' => $otherTenant->id,
            'name' => 'Karyawan Tenant Lain',
            'position' => 'Kasir',
            'employment_status' => 'newbie',
            'is_active' => true,
        ]);

        $this->actingAs($tenantOwner)
            ->patch(route('employees.employment-status', $otherEmployee), ['employment_status' => 'contract'])
            ->assertForbidden();
        $this->actingAs($supervisor)
            ->patch(route('employees.employment-status', $otherEmployee), ['employment_status' => 'contract'])
            ->assertForbidden();
    }
}
