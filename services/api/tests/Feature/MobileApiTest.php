<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MobileApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_tenant_can_login_and_load_its_outlets_and_products(): void
    {
        $login = $this->postJson('/api/v1/login', [
            'email' => 'tenant@blesspos.test',
            'password' => 'password',
        ])->assertOk()->assertJsonPath('success', true);

        $token = $login->json('data.token');
        $headers = ['Authorization' => 'Bearer '.$token];

        $this->getJson('/api/v1/outlets', $headers)
            ->assertOk()
            ->assertJsonPath('data.0.code', 'BL-DMO');

        $this->getJson('/api/v1/outlets/1/products', $headers)
            ->assertOk()
            ->assertJsonPath('data.0.stock', 100);
    }

    public function test_sale_uses_server_price_and_decrements_inventory_once(): void
    {
        $login = $this->postJson('/api/v1/login', [
            'email' => 'tenant@blesspos.test',
            'password' => 'password',
        ])->assertOk();
        $headers = ['Authorization' => 'Bearer '.$login->json('data.token')];

        $payload = [
            'outlet_id' => 1,
            'employee_id' => 1,
            'items' => [[
                'product_id' => 1,
                'variant_id' => 1,
                'quantity' => 2,
            ]],
            'payment_method' => 'Tunai',
            'paid_amount' => 50000,
            'local_id' => 'mobile-test-sale-1',
        ];

        $sale = $this->postJson('/api/v1/sales', $payload, $headers)
            ->assertCreated()
            ->assertJsonPath('data.grand_total', 50000);

        $this->assertSame(50000.0, (float) $sale->json('data.grand_total'));
        $this->assertSame(98.0, (float) DB::table('stock_balances')->where('product_variant_id', 1)->value('quantity_on_hand'));

        $again = $this->postJson('/api/v1/sales', $payload, $headers)
            ->assertOk()
            ->assertJsonPath('message', 'Transaksi sudah tersinkronisasi.');

        $this->assertSame($sale->json('data.id'), $again->json('data.id'));
        $this->assertSame(1, DB::table('sales')->count());
    }

    public function test_employee_pin_is_checked_by_api(): void
    {
        $login = $this->postJson('/api/v1/login', [
            'email' => 'tenant@blesspos.test',
            'password' => 'password',
        ])->assertOk();
        $headers = ['Authorization' => 'Bearer '.$login->json('data.token')];

        $this->postJson('/api/v1/outlets/1/employees/1/verify-pin', ['pin' => '123456'], $headers)
            ->assertOk()
            ->assertJsonPath('data.name', 'Kasir Demo');

        $this->postJson('/api/v1/outlets/1/employees/1/verify-pin', ['pin' => '000000'], $headers)
            ->assertUnprocessable();
    }

    public function test_inventory_adjustment_and_attendance_are_saved_for_the_selected_outlet(): void
    {
        $login = $this->postJson('/api/v1/login', [
            'email' => 'tenant@blesspos.test',
            'password' => 'password',
        ])->assertOk();
        $headers = ['Authorization' => 'Bearer '.$login->json('data.token')];

        $this->getJson('/api/v1/outlets/1/inventory', $headers)
            ->assertOk()
            ->assertJsonPath('data.items.0.quantity_on_hand', 100);

        $this->postJson('/api/v1/outlets/1/inventory/adjustments', [
            'variant_id' => 1,
            'counted_quantity' => 95,
            'reason' => 'Stok opname',
        ], $headers)
            ->assertCreated()
            ->assertJsonPath('data.quantity_change', -5);

        $this->assertSame(95.0, (float) DB::table('stock_balances')->where('product_variant_id', 1)->value('quantity_on_hand'));

        $this->postJson('/api/v1/outlets/1/attendances', [
            'employee_id' => 1,
            'attendance_date' => '2026-12-07',
            'check_in_at' => '2026-12-07 09:00:00',
            'check_out_at' => '2026-12-07 17:00:00',
            'status' => 'present',
        ], $headers)
            ->assertOk()
            ->assertJsonPath('data.work_duration_minutes', 480);
    }

    public function test_purchase_receipt_adds_stock_and_customer_is_tenant_scoped(): void
    {
        $login = $this->postJson('/api/v1/login', [
            'email' => 'tenant@blesspos.test',
            'password' => 'password',
        ])->assertOk();
        $headers = ['Authorization' => 'Bearer '.$login->json('data.token')];
        $supplierId = DB::table('suppliers')->insertGetId([
            'tenant_id' => 1,
            'name' => 'Supplier Test',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $purchase = $this->postJson('/api/v1/purchases', [
            'supplier_id' => $supplierId,
            'warehouse_id' => 1,
            'outlet_id' => 1,
            'purchase_date' => '2026-12-07',
            'items' => [[
                'variant_id' => 1,
                'quantity' => 10,
                'unit_cost' => 12000,
            ]],
        ], $headers)->assertCreated();

        $purchaseItemId = DB::table('purchase_items')
            ->where('purchase_id', $purchase->json('data.id'))
            ->value('id');
        $this->postJson('/api/v1/purchases/'.$purchase->json('data.id').'/receive', [
            'items' => [['purchase_item_id' => $purchaseItemId, 'quantity' => 5]],
        ], $headers)
            ->assertCreated();

        $this->assertSame(105.0, (float) DB::table('stock_balances')->where('product_variant_id', 1)->value('quantity_on_hand'));
        $this->assertDatabaseHas('purchases', [
            'id' => $purchase->json('data.id'),
            'tenant_id' => 1,
            'status' => 'partially_received',
        ]);

        $this->postJson('/api/v1/customers', [
            'name' => 'Pelanggan API',
            'phone' => '08123456789',
        ], $headers)->assertCreated();
        $this->getJson('/api/v1/customers', $headers)
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Pelanggan API');
    }

    public function test_outlet_can_create_and_list_reservations_gift_cards_and_loyalty_programs(): void
    {
        $login = $this->postJson('/api/v1/login', [
            'email' => 'tenant@blesspos.test',
            'password' => 'password',
        ])->assertOk();
        $headers = ['Authorization' => 'Bearer '.$login->json('data.token')];

        $this->postJson('/api/v1/outlets/1/reservations', [
            'customer_name' => 'Tamu Reservasi',
            'customer_phone' => '08123456789',
            'reservation_at' => '2026-12-10 18:30:00',
            'guest_count' => 4,
            'notes' => 'Meja dekat jendela',
        ], $headers)
            ->assertCreated()
            ->assertJsonPath('data.status', 'pending');

        $this->postJson('/api/v1/loyalty/programs', [
            'name' => 'Poin Bless',
            'spend_amount' => 10000,
            'points_earned' => 1,
            'reward_points' => 100,
            'reward_amount' => 10000,
        ], $headers)
            ->assertCreated()
            ->assertJsonPath('data.name', 'Poin Bless');

        $giftCard = $this->postJson('/api/v1/outlets/1/gift-cards', [
            'recipient_name' => 'Penerima Gift Card',
            'initial_balance' => 50000,
        ], $headers)
            ->assertCreated()
            ->assertJsonPath('data.balance', 50000);

        $this->assertStringStartsWith('GC-', $giftCard->json('data.code'));
        $this->getJson('/api/v1/outlets/1/reservations', $headers)
            ->assertOk()
            ->assertJsonPath('data.0.customer_name', 'Tamu Reservasi');
        $this->getJson('/api/v1/loyalty/programs', $headers)
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Poin Bless');
        $this->getJson('/api/v1/outlets/1/gift-cards', $headers)
            ->assertOk()
            ->assertJsonPath('data.0.code', $giftCard->json('data.code'))
            ->assertJsonPath('data.0.balance', 50000);

        $this->getJson('/api/v1/outlets/999/reservations', $headers)->assertNotFound();
        $this->getJson('/api/v1/outlets/999/gift-cards', $headers)->assertNotFound();
    }

    public function test_non_cash_sale_requires_reference_and_records_manual_confirmation(): void
    {
        $login = $this->postJson('/api/v1/login', [
            'email' => 'tenant@blesspos.test',
            'password' => 'password',
        ])->assertOk();
        $headers = ['Authorization' => 'Bearer '.$login->json('data.token')];
        $payload = [
            'outlet_id' => 1,
            'employee_id' => 1,
            'items' => [[
                'product_id' => 1,
                'variant_id' => 1,
                'quantity' => 1,
            ]],
            'payment_method' => 'Transfer / QRIS Manual',
            'paid_amount' => 25000,
            'local_id' => 'manual-payment-test',
        ];

        $this->postJson('/api/v1/sales', $payload, $headers)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('reference_number');
        $this->assertSame(0, DB::table('sales')->count());

        $payload['reference_number'] = 'REF-TEST-001';
        $sale = $this->postJson('/api/v1/sales', $payload, $headers)->assertCreated();
        $payment = DB::table('sale_payments')->where('sale_id', $sale->json('data.id'))->first();

        $this->assertSame('REF-TEST-001', $payment->reference_number);
        $this->assertSame('cashier_manual', json_decode($payment->metadata, true)['confirmation_source']);
    }

    public function test_manager_can_create_a_product_employee_and_update_outlet_settings(): void
    {
        $login = $this->postJson('/api/v1/login', [
            'email' => 'tenant@blesspos.test',
            'password' => 'password',
        ])->assertOk();
        $headers = ['Authorization' => 'Bearer '.$login->json('data.token')];

        $product = $this->postJson('/api/v1/products', [
            'outlet_id' => 1,
            'category_id' => 1,
            'name' => 'Produk Baru',
            'variant_name' => 'Reguler',
            'sku' => 'NEW-PRODUCT-1',
            'selling_price' => 15000,
            'cost_price' => 9000,
            'opening_stock' => 20,
        ], $headers)->assertCreated();

        $this->assertSame(
            20.0,
            (float) DB::table('stock_balances')->where('product_variant_id', $product->json('data.variant_id'))->value('quantity_on_hand')
        );

        $employee = $this->postJson('/api/v1/outlets/1/employees', [
            'name' => 'Kasir Baru',
            'job_title' => 'Kasir',
            'pin' => '654321',
        ], $headers)->assertCreated();
        $this->postJson('/api/v1/outlets/1/employees/'.$employee->json('data.id').'/verify-pin', [
            'pin' => '654321',
        ], $headers)->assertOk();

        $this->patchJson('/api/v1/outlets/1/settings', [
            'name' => 'Bless Outlet Baru',
            'sales_tax_enabled' => true,
            'sales_tax_rate' => 11,
        ], $headers)
            ->assertOk()
            ->assertJsonPath('data.outlet.name', 'Bless Outlet Baru')
            ->assertJsonPath('data.settings.sales_tax_enabled', 1);
    }

    public function test_report_api_returns_empty_period_summary_without_fabricated_sales(): void
    {
        $login = $this->postJson('/api/v1/login', [
            'email' => 'tenant@blesspos.test',
            'password' => 'password',
        ])->assertOk();

        $this->getJson('/api/v1/reports?from=2020-01-01&to=2020-01-31', [
            'Authorization' => 'Bearer '.$login->json('data.token'),
        ])
            ->assertOk()
            ->assertJsonPath('data.transaction_count', 0)
            ->assertJsonPath('data.gross_sales', 0);
    }
}
