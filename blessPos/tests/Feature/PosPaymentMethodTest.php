<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PosPaymentMethodTest extends TestCase
{
    use RefreshDatabase;

    public function test_qris_payment_uses_the_final_server_calculated_amount(): void
    {
        $this->seed();
        $user = User::where('email', 'tenant@blesspos.test')->firstOrFail();
        $customerId = DB::table('customers')->insertGetId([
            'tenant_id' => $user->tenant_id,
            'name' => 'Pelanggan QRIS',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $product = Product::create([
            'tenant_id' => $user->tenant_id,
            'name' => 'Produk QRIS',
            'selling_price' => 10000,
            'cost_price' => 5000,
            'stock' => 2,
            'is_active' => true,
        ]);
        $voucherId = DB::table('vouchers')->insertGetId([
            'tenant_id' => $user->tenant_id,
            'code' => 'QRISPROMO',
            'name' => 'Diskon QRIS',
            'discount_type' => 'fixed',
            'discount_value' => 1000,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('voucher_claims')->insert([
            'tenant_id' => $user->tenant_id,
            'voucher_id' => $voucherId,
            'customer_id' => $customerId,
            'claimed_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($user)
            ->post(route('pos.store'), [
                'items' => [['product_id' => $product->id, 'quantity' => 1]],
                'payment_method' => 'qris',
                'discount' => 500,
                'customer_id' => $customerId,
                'voucher_code' => 'QRISPROMO',
            ])
            ->assertRedirect(route('transactions.index'));

        $transaction = Transaction::where('customer_id', $customerId)->firstOrFail();
        $this->assertSame('8500.00', $transaction->total);
        $this->assertSame('8500.00', $transaction->paid_amount);
        $this->assertSame('0.00', $transaction->change_amount);
    }

    public function test_mixed_payment_is_not_available_for_new_pos_transactions(): void
    {
        $this->seed();
        $user = User::where('email', 'tenant@blesspos.test')->firstOrFail();
        $product = Product::create([
            'tenant_id' => $user->tenant_id,
            'name' => 'Produk Pembayaran',
            'selling_price' => 10000,
            'cost_price' => 5000,
            'stock' => 2,
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->get(route('pos.index'))
            ->assertOk()
            ->assertDontSee('Campuran')
            ->assertSee('Nominal QRIS mengikuti total akhir transaksi secara otomatis.');
        $this->post(route('pos.store'), [
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
            'payment_method' => 'mixed',
            'paid_amount' => 10000,
        ])->assertRedirect()->assertSessionHasErrors('payment_method');

        $this->assertSame(2, (int) $product->fresh()->stock);
    }

    public function test_card_payment_keeps_the_cashier_entered_amount(): void
    {
        $this->seed();
        $user = User::where('email', 'tenant@blesspos.test')->firstOrFail();
        $product = Product::create([
            'tenant_id' => $user->tenant_id,
            'name' => 'Produk Kartu',
            'selling_price' => 10000,
            'cost_price' => 5000,
            'stock' => 2,
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->post(route('pos.store'), [
                'items' => [['product_id' => $product->id, 'quantity' => 1]],
                'payment_method' => 'card',
                'paid_amount' => 12000,
            ])
            ->assertRedirect(route('transactions.index'));

        $transaction = Transaction::where('tenant_id', $user->tenant_id)->firstOrFail();
        $this->assertSame('10000.00', $transaction->total);
        $this->assertSame('12000.00', $transaction->paid_amount);
        $this->assertSame('2000.00', $transaction->change_amount);
    }
}
