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

        DB::table('categories')->updateOrInsert(
            ['tenant_id' => $tenant->id, 'slug' => 'makanan'],
            [
                'name' => 'Makanan',
                'description' => 'Kategori produk makanan',
                'sort_order' => 1,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );
        $categoryId = DB::table('categories')
            ->where('tenant_id', $tenant->id)
            ->where('slug', 'makanan')
            ->value('id');

        DB::table('units')->updateOrInsert(
            ['code' => 'PCS'],
            [
                'name' => 'Pieces',
                'symbol' => 'pcs',
                'unit_type' => 'quantity',
                'decimal_places' => 0,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );
        $unitId = DB::table('units')->where('code', 'PCS')->value('id');

        DB::table('warehouses')->updateOrInsert(
            ['tenant_id' => $tenant->id, 'code' => 'OUTLET-1'],
            [
                'outlet_id' => $outlet->id,
                'name' => 'Gudang Outlet Bless Demo',
                'warehouse_type' => 'outlet_stock',
                'address' => $outlet->address,
                'is_default' => true,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );
        $warehouseId = DB::table('warehouses')
            ->where('tenant_id', $tenant->id)
            ->where('code', 'OUTLET-1')
            ->value('id');

        DB::table('outlet_inventory_settings')->updateOrInsert(
            ['outlet_id' => $outlet->id],
            [
                'tenant_id' => $tenant->id,
                'default_warehouse_id' => $warehouseId,
                'stock_tracking_enabled' => true,
                'allow_negative_stock' => false,
                'low_stock_alert_enabled' => true,
                'costing_method' => 'weighted_average',
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );

        foreach ([
            ['Nasi Goreng', 'NASGOR', 25000],
            ['Mie Goreng', 'MIEGOR', 22000],
            ['Ayam Geprek', 'AYGEPREK', 28000],
            ['Es Teh', 'ESTEH', 8000],
            ['Kopi Susu', 'KOPSUS', 18000],
        ] as $index => [$name, $code, $price]) {
            DB::table('products')->updateOrInsert(
                ['tenant_id' => $tenant->id, 'code' => $code],
                [
                    'category_id' => $categoryId,
                    'base_unit_id' => $unitId,
                    'name' => $name,
                    'product_type' => 'goods',
                    'track_stock' => true,
                    'is_active' => true,
                    'sort_order' => $index + 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
            $productId = DB::table('products')->where('tenant_id', $tenant->id)->where('code', $code)->value('id');

            DB::table('product_variants')->updateOrInsert(
                ['tenant_id' => $tenant->id, 'sku' => $code.'-REG'],
                [
                    'product_id' => $productId,
                    'name' => 'Reguler',
                    'barcode' => $code.'0001',
                    'is_default' => true,
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
            $variantId = DB::table('product_variants')->where('tenant_id', $tenant->id)->where('sku', $code.'-REG')->value('id');

            DB::table('product_outlets')->updateOrInsert(
                ['outlet_id' => $outlet->id, 'product_id' => $productId],
                [
                    'tenant_id' => $tenant->id,
                    'outlet_sku' => $code,
                    'is_available' => true,
                    'sort_order' => $index + 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );

            DB::table('outlet_product_prices')->updateOrInsert(
                ['outlet_id' => $outlet->id, 'product_variant_id' => $variantId],
                [
                    'tenant_id' => $tenant->id,
                    'selling_price' => $price,
                    'cost_price' => (int) round($price * 0.65),
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );

            DB::table('stock_balances')->updateOrInsert(
                ['warehouse_id' => $warehouseId, 'product_variant_id' => $variantId],
                [
                    'tenant_id' => $tenant->id,
                    'quantity_on_hand' => 100,
                    'quantity_reserved' => 0,
                    'average_cost' => (int) round($price * 0.65),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }
    }
}