<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Foodcourt;
use App\Models\Tenant;
use App\Models\Role;
use App\Models\Permission;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $roles = [
            ['name' => 'Bless POS Super Admin', 'slug' => 'bless-pos-super-admin', 'scope' => 'global'],
            ['name' => 'Foodcourt Owner/Admin', 'slug' => 'foodcourt-owner-admin', 'scope' => 'foodcourt'],
            ['name' => 'Tenant Owner', 'slug' => 'tenant-owner', 'scope' => 'tenant'],
            ['name' => 'Supervisor Tenant', 'slug' => 'tenant-supervisor', 'scope' => 'tenant'],
            ['name' => 'Manager', 'slug' => 'manager', 'scope' => 'tenant'],
            ['name' => 'Kasir', 'slug' => 'kasir', 'scope' => 'tenant'],
            ['name' => 'Karyawan', 'slug' => 'karyawan', 'scope' => 'tenant'],
        ];

        foreach ($roles as $role) {
            Role::firstOrCreate(['slug' => $role['slug']], $role);
        }

        $permissions = [
            ['name' => 'Kelola Produk', 'slug' => 'products.manage', 'module' => 'products'],
            ['name' => 'Kelola Kasir', 'slug' => 'pos.manage', 'module' => 'pos'],
            ['name' => 'Kelola Stok', 'slug' => 'stock.manage', 'module' => 'stock'],
            ['name' => 'Kelola Laporan', 'slug' => 'reports.view', 'module' => 'reports'],
            ['name' => 'Kelola Tenant', 'slug' => 'tenants.manage', 'module' => 'tenants'],
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['slug' => $permission['slug']], $permission);
        }

        $adminRole = Role::where('slug', 'bless-pos-super-admin')->first();
        $adminRole->permissions()->sync(Permission::pluck('id'));

        $foodcourt = Foodcourt::firstOrCreate(
            ['slug' => 'bless-foodcourt'],
            [
                'name' => 'Bless Foodcourt',
                'owner_name' => 'Administrator',
                'email' => 'owner@blesspos.test',
                'phone' => '081200000000',
                'address' => 'Jl. Utama No. 1',
                'is_active' => true,
            ]
        );

        $tenant = Tenant::firstOrCreate(
            ['foodcourt_id' => $foodcourt->id, 'slug' => 'tenant-demo'],
            [
                'name' => 'Tenant Demo',
                'owner_name' => 'Pemilik Tenant',
                'email' => 'tenant@blesspos.test',
                'phone' => '081200000001',
                'is_active' => true,
            ]
        );

        User::updateOrCreate(
            ['email' => 'admin@blesspos.test'],
            [
                'name' => 'Bless POS Admin',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
                'role_id' => $adminRole->id,
                'foodcourt_id' => $foodcourt->id,
                'tenant_id' => null,
                'is_active' => true,
            ]
        );

        $tenantRole = Role::where('slug', 'tenant-owner')->first();
        User::updateOrCreate(
            ['email' => 'tenant@blesspos.test'],
            [
                'name' => 'Pemilik Tenant',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
                'role_id' => $tenantRole->id,
                'foodcourt_id' => $foodcourt->id,
                'tenant_id' => $tenant->id,
                'is_active' => true,
            ]
        );
    }
}
