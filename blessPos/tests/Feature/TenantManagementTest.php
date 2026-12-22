<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\Foodcourt;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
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

    public function test_tenant_can_activate_and_deactivate_its_employees(): void
    {
        $this->seed();
        $tenantUser = User::where('email', 'tenant@blesspos.test')->firstOrFail();
        $employee = Employee::create([
            'tenant_id' => $tenantUser->tenant_id,
            'name' => 'Status Karyawan',
            'is_active' => true,
        ]);
        $this->actingAs($tenantUser);

        $this->get('/employees')
            ->assertOk()
            ->assertSee('Nonaktifkan');
        $this->patch(route('employees.status', $employee), ['is_active' => false])
            ->assertRedirect()
            ->assertSessionHas('success', 'Karyawan dinonaktifkan.');
        $this->assertDatabaseHas('employees', [
            'id' => $employee->id,
            'is_active' => false,
        ]);
        $this->get('/employees')->assertOk()->assertSee('Nonaktif');

        $this->post('/attendances', [
            'employee_id' => $employee->id,
            'attendance_date' => now()->toDateString(),
            'status' => 'present',
        ])->assertStatus(422);

        $this->patch(route('employees.status', $employee), ['is_active' => true])
            ->assertRedirect()
            ->assertSessionHas('success', 'Karyawan berhasil diaktifkan.');
        $this->assertDatabaseHas('employees', [
            'id' => $employee->id,
            'is_active' => true,
        ]);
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

    public function test_tenant_owner_can_create_another_login_with_username_and_password(): void
    {
        $this->seed();
        $tenantOwner = User::where('email', 'tenant@blesspos.test')->firstOrFail();
        $tenant = Tenant::findOrFail($tenantOwner->tenant_id);

        $this->actingAs($tenantOwner)
            ->get(route('account-users.index'))
            ->assertOk()
            ->assertSee('Buat akun tenant / SPV')
            ->assertSee('Username');

        $this->post(route('account-users.store'), [
            'name' => 'Admin Cabang',
            'username' => 'admin-cabang',
            'email' => 'admin.cabang@blesspos.test',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])->assertRedirect()
            ->assertSessionHas('success', 'Akun pengguna berhasil dibuat.');

        $newUser = User::where('username', 'admin-cabang')->firstOrFail();
        $this->assertSame($tenant->id, $newUser->tenant_id);
        $this->assertSame('tenant-owner', $newUser->role->slug);
        $this->assertTrue(Hash::check('new-password', $newUser->password));

        $this->actingAs($tenantOwner)
            ->post(route('account-users.store'), [
                'name' => 'Admin Duplikat',
                'username' => 'ADMIN-CABANG',
                'email' => 'admin.duplikat@blesspos.test',
                'password' => 'new-password',
                'password_confirmation' => 'new-password',
            ])->assertSessionHasErrors([
                'username' => 'Username sudah digunakan. Silakan pilih username lain.',
            ]);

        auth()->logout();
        $this->post('/login', [
            'email' => 'admin-cabang',
            'password' => 'new-password',
        ])->assertRedirect(route('dashboard'));
    }

    public function test_admin_can_activate_foodcourt_and_use_it_for_new_tenants(): void
    {
        $this->seed();
        $admin = User::where('email', 'admin@blesspos.test')->firstOrFail();
        $foodcourt = Foodcourt::create([
            'name' => 'Foodcourt Nonaktif',
            'slug' => 'foodcourt-nonaktif',
            'is_active' => false,
        ]);
        $this->actingAs($admin);

        $this->get(route('foodcourts.index'))
            ->assertOk()
            ->assertSee('Nonaktif')
            ->assertSee('Aktifkan');

        $this->patch(route('foodcourts.status', $foodcourt), ['is_active' => true])
            ->assertRedirect()
            ->assertSessionHas('success', 'Foodcourt berhasil diaktifkan.');
        $this->assertDatabaseHas('foodcourts', [
            'id' => $foodcourt->id,
            'is_active' => true,
        ]);
        $this->get(route('tenants.index'))
            ->assertOk()
            ->assertSee('Foodcourt Nonaktif');
    }

    public function test_admin_can_create_an_additional_login_account_for_a_tenant(): void
    {
        $this->seed();
        $admin = User::where('email', 'admin@blesspos.test')->firstOrFail();
        $tenant = Tenant::where('slug', 'tenant-demo')->firstOrFail();

        $this->actingAs($admin)
            ->get('/tenants')
            ->assertOk()
            ->assertSee('Akun Login')
            ->assertSee('Tambah akun login');

        $dashboard = $this->get('/dashboard')->assertOk();
        $this->assertSame(2, substr_count($dashboard->getContent(), 'Pengelolaan Tenant'));

        $this->post(route('tenants.users.store', $tenant), [
            'name' => 'Akun Tambahan',
            'username' => 'akun-tambahan',
            'email' => 'tambahan@blesspos.test',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])->assertRedirect()
            ->assertSessionHas('success', 'Akun login berhasil ditambahkan ke tenant.');

        $newUser = User::where('email', 'tambahan@blesspos.test')->firstOrFail();
        $this->assertSame($tenant->id, $newUser->tenant_id);
        $this->assertSame('akun-tambahan', $newUser->username);
        $this->assertSame('tenant-owner', $newUser->role->slug);
        $this->assertTrue($newUser->is_active);
        $this->assertTrue(Hash::check('new-password', $newUser->password));

        auth()->logout();
        $this->post('/login', [
            'email' => 'tambahan@blesspos.test',
            'password' => 'new-password',
        ])->assertRedirect(route('dashboard'));
        $this->get('/dashboard')->assertOk();
    }

    public function test_foodcourt_admin_can_manage_tenants_across_foodcourts(): void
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
            ->assertSee('Tenant Lain');

        $this->post(route('tenants.users.store', $otherTenant), [
            'name' => 'Akun Tidak Boleh',
            'username' => 'akun-tenant-lain',
            'email' => 'outside@blesspos.test',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])->assertRedirect();
        $this->assertDatabaseHas('users', [
            'tenant_id' => $otherTenant->id,
            'email' => 'outside@blesspos.test',
        ]);

        $this->patch(route('tenants.status', $otherTenant), ['is_active' => 0])
            ->assertRedirect();
        $this->assertDatabaseHas('tenants', [
            'id' => $otherTenant->id,
            'is_active' => false,
        ]);
    }
}
