<?php

namespace Tests\Feature;

use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TransactionPrintTest extends TestCase
{
    use RefreshDatabase;

    public function test_transaction_detail_renders_receipt_and_kitchen_print_formats(): void
    {
        $this->seed();
        $user = User::where('email', 'tenant@blesspos.test')->firstOrFail();
        $transaction = Transaction::create([
            'tenant_id' => $user->tenant_id,
            'cashier_id' => $user->id,
            'invoice_number' => 'INV-PRINT-1',
            'subtotal' => 12000,
            'total' => 12000,
            'paid_amount' => 15000,
            'change_amount' => 3000,
            'payment_method' => 'cash',
            'status' => 'completed',
        ]);
        TransactionItem::create([
            'transaction_id' => $transaction->id,
            'product_name' => 'Nasi Cetak',
            'quantity' => 2,
            'unit_price' => 6000,
            'subtotal' => 12000,
        ]);

        $this->actingAs($user)
            ->get(route('transactions.show', $transaction))
            ->assertOk()
            ->assertSee('BLESS POS')
            ->assertSee('INV-PRINT-1')
            ->assertSee('Nasi Cetak')
            ->assertSee('window.print()');

        $this->get(route('transactions.show', ['transaction' => $transaction->id, 'format' => 'kitchen']))
            ->assertOk()
            ->assertSee('TIKET DAPUR')
            ->assertSee('Nasi Cetak')
            ->assertDontSee('Rp 12.000');
    }

    public function test_transaction_print_is_limited_to_the_current_tenant(): void
    {
        $this->seed();
        $user = User::where('email', 'tenant@blesspos.test')->firstOrFail();
        $otherTenantId = DB::table('tenants')->insertGetId([
            'foodcourt_id' => $user->foodcourt_id,
            'name' => 'Tenant Transaksi Lain',
            'slug' => 'tenant-transaksi-lain',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $transaction = Transaction::create([
            'tenant_id' => $otherTenantId,
            'invoice_number' => 'INV-OTHER-TENANT',
            'subtotal' => 1000,
            'total' => 1000,
            'paid_amount' => 1000,
            'payment_method' => 'cash',
            'status' => 'completed',
        ]);

        $this->actingAs($user)
            ->get(route('transactions.show', $transaction))
            ->assertNotFound();
    }
}
