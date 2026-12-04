<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Tenant;
use App\Models\Outlet;
use App\Models\User;
use App\Models\Role;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            PermissionSeeder::class,
            SubscriptionPlanSeeder::class,
        ]);

        $tenant = Tenant::firstOrCreate(
            ['slug' => 'bless-demo'],
            [
                'name' => 'Bless Demo',
                'business_type' => 'foodcourt',
                'email' => 'tenant@blesspos.test',
                'phone' => '081200000001',
                'status' => 'active',
            ]
        );

        $outlet = Outlet::firstOrCreate(
            ['tenant_id' => $tenant->id, 'code' => 'BL-DMO'],
            [
                'name' => 'Bless Demo Outlet',
                'type' => 'restaurant',
                'category' => 'Foodcourt',
                'address' => 'Jl. Utama No. 1',
                'city' => 'Palembang',
                'province' => 'Sumatera Selatan',
                'status' => 'active',
            ]
        );

        $role = Role::firstOrCreate(
            ['tenant_id' => $tenant->id, 'slug' => 'tenant-owner'],
            ['name' => 'Tenant Owner', 'is_system' => true]
        );

        $user = User::updateOrCreate(
            ['email' => 'tenant@blesspos.test'],
            [
                'tenant_id' => $tenant->id,
                'name' => 'Pemilik Bless',
                'password' => Hash::make('password'),
                'account_type' => 'tenant',
                'phone' => '081200000001',
                'status' => 'active',
            ]
        );

        DB::table('user_outlets')->updateOrInsert(
            ['user_id' => $user->id, 'outlet_id' => $outlet->id],
            ['role_id' => $role->id, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]
        );

        DB::table('employees')->updateOrInsert(
            ['outlet_id' => $outlet->id, 'employee_code' => 'EMP-001'],
            [
                'tenant_id' => $tenant->id,
                'name' => 'Kasir Demo',
                'job_title' => 'Kasir',
                'phone' => null,
                'email' => null,
                'pin_hash' => Hash::make('123456'),
                'join_date' => null,
                'resign_date' => null,
                'status' => 'active',
                'notes' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );

        $categoryId = DB::table('categories')->insertGetId([
            'tenant_id' => $tenant->id,
            'name' => 'Makanan',
            'slug' => 'makanan',
            'description' => 'Kategori produk makanan',
            'sort_order' => 1,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $unitId = DB::table('units')->insertGetId([
            'name' => 'Pieces',
            'code' => 'PCS',
            'symbol' => 'pcs',
            'unit_type' => 'quantity',
            'decimal_places' => 0,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        foreach ([
            ['Nasi Goreng', 'NASGOR', 25000],
            ['Mie Goreng', 'MIEGOR', 22000],
            ['Ayam Geprek', 'AYGEPREK', 28000],
            ['Es Teh', 'ESTEH', 8000],
            ['Kopi Susu', 'KOPSUS', 18000],
        ] as $index => [$name, $code, $price]) {
            $productId = DB::table('products')->insertGetId([
                'tenant_id' => $tenant->id,
                'category_id' => $categoryId,
                'base_unit_id' => $unitId,
                'code' => $code,
                'name' => $name,
                'product_type' => 'goods',
                'track_stock' => true,
                'is_active' => true,
                'sort_order' => $index + 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $variantId = DB::table('product_variants')->insertGetId([
                'tenant_id' => $tenant->id,
                'product_id' => $productId,
                'name' => 'Reguler',
                'sku' => $code.'-REG',
                'barcode' => $code.'0001',
                'is_default' => true,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('product_outlets')->insert([
                'tenant_id' => $tenant->id,
                'outlet_id' => $outlet->id,
                'product_id' => $productId,
                'outlet_sku' => $code,
                'is_available' => true,
                'sort_order' => $index + 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('outlet_product_prices')->insert([
                'tenant_id' => $tenant->id,
                'outlet_id' => $outlet->id,
                'product_variant_id' => $variantId,
                'selling_price' => $price,
                'cost_price' => (int) round($price * 0.65),
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}