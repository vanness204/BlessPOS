<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class VoucherPosTest extends TestCase
{
    use RefreshDatabase;

    public function test_claimed_voucher_applies_once_to_a_customer_transaction(): void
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
        ])->assertRedirect(route('transactions.index'));

        $transaction = Transaction::where('customer_id', $customerId)->firstOrFail();
        $this->assertSame('1000.00', $transaction->discount);
        $this->assertSame('9000.00', $transaction->total);
        $this->assertDatabaseHas('voucher_claims', [
            'voucher_id' => $voucherId,
            'customer_id' => $customerId,
            'used_transaction_id' => $transaction->id,
        ]);

        $this->post(route('pos.store'), [
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
            'payment_method' => 'cash',
            'paid_amount' => 10000,
            'customer_id' => $customerId,
            'voucher_code' => 'PROMO10',
        ])->assertStatus(422);
        $this->assertSame(2, (int) $product->fresh()->stock);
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

        $this->assertDatabaseMissing('voucher_claims', [
            'voucher_id' => $voucherId,
            'customer_id' => $customerId,
        ]);
    }
}
