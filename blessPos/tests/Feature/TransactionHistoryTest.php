<?php

namespace Tests\Feature;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransactionHistoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_history_colors_cash_and_qris_and_hides_mixed_payment_transactions(): void
    {
        $this->seed();
        $user = User::where('email', 'tenant@blesspos.test')->firstOrFail();
        $this->createTransaction($user->tenant_id, 'INV-CASH-1', 'cash');
        $this->createTransaction($user->tenant_id, 'INV-QRIS-1', 'qris');
        $this->createTransaction($user->tenant_id, 'INV-MIXED-1', 'mixed');

        $this->actingAs($user)
            ->get(route('transactions.index'))
            ->assertOk()
            ->assertSee('INV-CASH-1')
            ->assertSee('INV-QRIS-1')
            ->assertDontSee('INV-MIXED-1')
            ->assertSee('bg-emerald-100 text-emerald-800')
            ->assertSee('bg-sky-100 text-sky-800');
    }

    private function createTransaction(int $tenantId, string $invoice, string $paymentMethod): void
    {
        Transaction::create([
            'tenant_id' => $tenantId,
            'invoice_number' => $invoice,
            'subtotal' => 1000,
            'discount' => 0,
            'tax' => 0,
            'service_fee' => 0,
            'total' => 1000,
            'paid_amount' => 1000,
            'change_amount' => 0,
            'payment_method' => $paymentMethod,
            'status' => 'completed',
        ]);
    }
}
