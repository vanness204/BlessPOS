<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class VoucherPosTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_manage_voucher_claims_without_exposing_cashier_pos(): void
    {
        $this->seed();
        $user = User::where('email', 'tenant@blesspos.test')->firstOrFail();
        $customerId = DB::table('customers')->insertGetId([
            'tenant_id' => $user->tenant_id,
            'name' => 'Pelanggan Voucher',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $product = Product::create([
            'tenant_id' => $user->tenant_id,
            'name' => 'Produk Voucher',
            'selling_price' => 10000,
            'cost_price' => 5000,
            'stock' => 3,
            'is_active' => true,
        ]);

        $this->actingAs($user)->post(route('vouchers.store'), [
            'code' => 'PROMO10',
            'name' => 'Diskon sepuluh persen',
            'discount_type' => 'percentage',
            'discount_value' => 10,
            'starts_at' => today()->toDateString(),
            'expires_at' => today()->addDays(7)->toDateString(),
            'usage_limit' => 1,
        ])->assertRedirect();
        $voucherId = DB::table('vouchers')->where('tenant_id', $user->tenant_id)->value('id');

        $this->post(route('vouchers.claim', $voucherId), ['customer_id' => $customerId])
            ->assertRedirect();
        $this->get(route('vouchers.index'))
            ->assertOk()
            ->assertSee('Pelanggan Voucher (Sudah diklaim)')
            ->assertSee('Semua pelanggan sudah mengklaim voucher ini.')
            ->assertSee('disabled class="whitespace-nowrap', false);
        $this->post(route('vouchers.claim', $voucherId), ['customer_id' => $customerId])
            ->assertStatus(422);

        $this->post(route('pos.store'), [
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
            'payment_method' => 'cash',
            'paid_amount' => 9000,
            'customer_id' => $customerId,
            'voucher_code' => 'promo10',
        ])->assertNotFound();

        $this->assertDatabaseHas('voucher_claims', [
            'voucher_id' => $voucherId,
            'customer_id' => $customerId,
            'used_transaction_id' => null,
        ]);
        $this->assertSame(3, (int) $product->fresh()->stock);

        $this->post(route('pos.store'), [
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
            'payment_method' => 'cash',
            'paid_amount' => 10000,
            'customer_id' => $customerId,
            'voucher_code' => 'PROMO10',
        ])->assertNotFound();
        $this->assertSame(3, (int) $product->fresh()->stock);
    }

    public function test_tenant_cannot_claim_another_tenants_voucher_or_customer(): void
    {
        $this->seed();
        $user = User::where('email', 'tenant@blesspos.test')->firstOrFail();
        $otherTenantId = DB::table('tenants')->insertGetId([
            'foodcourt_id' => $user->foodcourt_id,
            'name' => 'Tenant Voucher Lain',
            'slug' => 'tenant-voucher-lain',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $voucherId = DB::table('vouchers')->insertGetId([
            'tenant_id' => $otherTenantId,
            'code' => 'OTHER',
            'name' => 'Voucher Lain',
            'discount_type' => 'fixed',
            'discount_value' => 1000,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $customerId = DB::table('customers')->insertGetId([
            'tenant_id' => $otherTenantId,
            'name' => 'Pelanggan Lain',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($user)
            ->post(route('vouchers.claim', $voucherId), ['customer_id' => $customerId])
            ->assertNotFound();
        $this->put(route('vouchers.update', $voucherId), [
            'code' => 'OTHER',
            'name' => 'Voucher Lain',
            'discount_type' => 'fixed',
            'discount_value' => 1000,
        ])->assertNotFound();
        $this->patch(route('vouchers.status', $voucherId), ['is_active' => 0])
            ->assertNotFound();

        $this->assertDatabaseMissing('voucher_claims', [
            'voucher_id' => $voucherId,
            'customer_id' => $customerId,
        ]);
        $this->assertDatabaseHas('vouchers', ['id' => $voucherId, 'name' => 'Voucher Lain', 'is_active' => true]);
    }

    public function test_voucher_can_be_edited_and_deactivated_without_removing_claim_history(): void
    {
        $this->seed();
        $user = User::where('email', 'tenant@blesspos.test')->firstOrFail();
        $customerId = DB::table('customers')->insertGetId([
            'tenant_id' => $user->tenant_id,
            'name' => 'Pelanggan Setia',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $voucherId = DB::table('vouchers')->insertGetId([
            'tenant_id' => $user->tenant_id,
            'code' => 'HEMAT10',
            'name' => 'Voucher Awal',
            'discount_type' => 'fixed',
            'discount_value' => 1000,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $claimId = DB::table('voucher_claims')->insertGetId([
            'tenant_id' => $user->tenant_id,
            'voucher_id' => $voucherId,
            'customer_id' => $customerId,
            'claimed_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($user)->get(route('vouchers.index'))
            ->assertOk()
            ->assertSee('Edit')
            ->assertSee('Nonaktifkan')
            ->assertSee('1 klaim');
        $this->actingAs($user)
            ->put(route('vouchers.update', $voucherId), [
                'code' => 'hemat20',
                'name' => 'Voucher Hemat Baru',
                'discount_type' => 'percentage',
                'discount_value' => 20,
                'usage_limit' => 5,
            ])
            ->assertRedirect()
            ->assertSessionHas('success', 'Voucher berhasil diperbarui.');
        $this->patch(route('vouchers.status', $voucherId), ['is_active' => 0])
            ->assertRedirect()
            ->assertSessionHas('success', 'Voucher berhasil dinonaktifkan.');

        $this->assertDatabaseHas('vouchers', [
            'id' => $voucherId,
            'code' => 'HEMAT20',
            'name' => 'Voucher Hemat Baru',
            'discount_value' => 20,
            'is_active' => false,
        ]);
        $this->assertDatabaseHas('voucher_claims', ['id' => $claimId, 'voucher_id' => $voucherId]);
    }

    public function test_admin_can_select_tenants_across_foodcourts_even_when_tenant_is_assigned(): void
    {
        $this->seed();
        $admin = User::where('email', 'admin@blesspos.test')->firstOrFail();
        $allowedTenantId = DB::table('tenants')->insertGetId([
            'foodcourt_id' => $admin->foodcourt_id,
            'name' => 'Tenant Admin Kedua',
            'slug' => 'tenant-admin-kedua',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $otherFoodcourtId = DB::table('foodcourts')->insertGetId([
            'name' => 'Foodcourt Di Luar Cakupan',
            'slug' => 'foodcourt-luar-cakupan',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $outsideTenantId = DB::table('tenants')->insertGetId([
            'foodcourt_id' => $otherFoodcourtId,
            'name' => 'Tenant Tidak Diizinkan',
            'slug' => 'tenant-tidak-diizinkan',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $admin->forceFill(['tenant_id' => $allowedTenantId])->save();
        $tenantNames = DB::table('tenants')->pluck('name');

        $voucherPage = $this->actingAs($admin)
            ->get(route('vouchers.index', ['tenant_id' => $allowedTenantId]))
            ->assertOk();
        foreach ($tenantNames as $tenantName) {
            $voucherPage->assertSee($tenantName);
        }

        $crmPage = $this->get(route('crm.index'))->assertOk();
        $employeePage = $this->get(route('employees.index'))->assertOk();
        foreach ($tenantNames as $tenantName) {
            $crmPage->assertSee($tenantName);
            $employeePage->assertSee($tenantName);
        }

        $this->post(route('crm.customers.store'), [
            'tenant_id' => $allowedTenantId,
            'name' => 'Pelanggan Tenant Kedua',
        ])->assertRedirect();
        $this->post(route('employees.store'), [
            'tenant_id' => $allowedTenantId,
            'name' => 'Karyawan Tenant Kedua',
            'position' => 'Kasir',
        ])->assertRedirect();

        $this->post(route('vouchers.store'), [
            'tenant_id' => $allowedTenantId,
            'code' => 'TENANTKEDUA',
            'name' => 'Voucher Tenant Kedua',
            'discount_type' => 'fixed',
            'discount_value' => 1000,
        ])->assertRedirect();
        $this->get(route('loyalty.index', ['tenant_id' => $allowedTenantId]))->assertOk();
        $this->post(route('loyalty.store'), [
            'tenant_id' => $allowedTenantId,
            'name' => 'Loyalti Tenant Kedua',
            'spend_amount' => 10000,
            'points_earned' => 1,
            'reward_points' => 100,
            'reward_amount' => 5000,
        ])->assertRedirect();

        $this->get(route('loyalty.index', ['tenant_id' => $outsideTenantId]))->assertOk();
        $this->post(route('loyalty.store'), [
            'tenant_id' => $outsideTenantId,
            'name' => 'Loyalti Tenant Luar Foodcourt',
            'spend_amount' => 10000,
            'points_earned' => 1,
            'reward_points' => 100,
            'reward_amount' => 5000,
        ])->assertRedirect();
        $this->get(route('vouchers.index', ['tenant_id' => $outsideTenantId]))
            ->assertOk()
            ->assertSee('Tenant Tidak Diizinkan');
        $this->post(route('vouchers.store'), [
            'tenant_id' => $outsideTenantId,
            'code' => 'OUTSIDECODE',
            'name' => 'Voucher Tidak Diizinkan',
            'discount_type' => 'fixed',
            'discount_value' => 1000,
        ])->assertRedirect();
        $this->assertDatabaseHas('vouchers', ['tenant_id' => $allowedTenantId, 'code' => 'TENANTKEDUA']);
        $this->assertDatabaseHas('loyalty_programs', ['tenant_id' => $allowedTenantId, 'name' => 'Loyalti Tenant Kedua']);
        $this->assertDatabaseHas('vouchers', ['tenant_id' => $outsideTenantId, 'code' => 'OUTSIDECODE']);
        $this->assertDatabaseHas('loyalty_programs', ['tenant_id' => $outsideTenantId, 'name' => 'Loyalti Tenant Luar Foodcourt']);
        $this->assertDatabaseHas('customers', ['tenant_id' => $allowedTenantId, 'name' => 'Pelanggan Tenant Kedua']);
        $this->assertDatabaseHas('employees', ['tenant_id' => $allowedTenantId, 'name' => 'Karyawan Tenant Kedua']);
    }
}
