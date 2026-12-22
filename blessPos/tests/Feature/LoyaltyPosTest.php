<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class LoyaltyPosTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_loyalty_migration_is_safe_when_columns_already_exist(): void
    {
        $migration = require database_path('migrations/2026_12_15_000005_add_customer_loyalty_to_transactions.php');
        $migration->up();

        $this->assertTrue(Schema::hasColumn('customers', 'points_balance'));
        $this->assertTrue(Schema::hasColumn('transactions', 'customer_id'));
        $this->assertTrue(Schema::hasTable('loyalty_point_transactions'));
    }

    public function test_admin_website_does_not_process_cashier_loyalty_transactions(): void
    {
        $this->seed();
        $user = User::where('email', 'tenant@blesspos.test')->firstOrFail();
        $customerId = DB::table('customers')->insertGetId([
            'tenant_id' => $user->tenant_id,
            'name' => 'Pelanggan Loyal',
            'points_balance' => 100,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('loyalty_programs')->insert([
            'tenant_id' => $user->tenant_id,
            'name' => 'Loyalti POS',
            'spend_amount' => 10000,
            'points_earned' => 5,
            'reward_points' => 20,
            'reward_amount' => 1000,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $product = Product::create([
            'tenant_id' => $user->tenant_id,
            'name' => 'Produk Loyalti',
            'selling_price' => 20000,
            'cost_price' => 10000,
            'stock' => 5,
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->post(route('pos.store'), [
                'items' => [['product_id' => $product->id, 'quantity' => 1]],
                'payment_method' => 'cash',
                'paid_amount' => 19000,
                'customer_id' => $customerId,
                'redeem_points' => 20,
            ])
            ->assertNotFound();

        $this->assertDatabaseHas('customers', [
            'id' => $customerId,
            'points_balance' => 100,
        ]);
        $this->assertDatabaseMissing('loyalty_point_transactions', ['customer_id' => $customerId]);
        $this->assertSame(5, (int) $product->fresh()->stock);
    }

    public function test_admin_website_does_not_expose_cashier_pos_to_other_tenants(): void
    {
        $this->seed();
        $user = User::where('email', 'tenant@blesspos.test')->firstOrFail();
        $otherTenantId = DB::table('tenants')->insertGetId([
            'foodcourt_id' => $user->foodcourt_id,
            'name' => 'Tenant Loyalty Lain',
            'slug' => 'tenant-loyalty-lain',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $customerId = DB::table('customers')->insertGetId([
            'tenant_id' => $otherTenantId,
            'name' => 'Pelanggan Tenant Lain',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $product = Product::create([
            'tenant_id' => $user->tenant_id,
            'name' => 'Produk POS',
            'selling_price' => 1000,
            'cost_price' => 500,
            'stock' => 2,
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->post(route('pos.store'), [
                'items' => [['product_id' => $product->id, 'quantity' => 1]],
                'payment_method' => 'cash',
                'paid_amount' => 1000,
                'customer_id' => $customerId,
            ])
            ->assertNotFound();

        $this->assertSame(2, (int) $product->fresh()->stock);
    }
}
