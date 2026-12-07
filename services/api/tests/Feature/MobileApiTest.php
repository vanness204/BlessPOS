<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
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

    public function test_foodcourt_admin_can_load_all_tenants_as_outlets(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->unsignedBigInteger('foodcourt_id')->nullable();
        });
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedBigInteger('foodcourt_id')->nullable();
        });
        if (!Schema::hasTable('foodcourts')) {
            Schema::create('foodcourts', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('status')->default('active');
                $table->timestamps();
            });
        }
        DB::table('foodcourts')->insert([
            'id' => 1,
            'name' => 'Bless Foodcourt',
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $secondTenantId = DB::table('tenants')->insertGetId([
            'foodcourt_id' => 1,
            'name' => 'Tenant Kedua',
            'slug' => 'tenant-kedua',
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('outlets')->insert([
            'tenant_id' => $secondTenantId,
            'name' => 'Tenant Kedua',
            'code' => 'TENANT-02',
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('users')
            ->where('email', 'tenant@blesspos.test')
            ->update([
                'tenant_id' => 1,
                'foodcourt_id' => 1,
                'account_type' => 'super_admin',
            ]);

        $login = $this->postJson('/api/v1/login', [
            'email' => 'tenant@blesspos.test',
            'password' => 'password',
        ])->assertOk();

        $this->getJson('/api/v1/outlets', [
            'Authorization' => 'Bearer '.$login->json('data.token'),
        ])
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonFragment(['name' => 'Tenant Kedua']);

        $this->getJson('/api/v1/outlets/2/employees', [
            'Authorization' => 'Bearer '.$login->json('data.token'),
            'X-Tenant-ID' => (string) $secondTenantId,
        ])->assertOk();
    }

    public function test_invalid_login_returns_a_clear_indonesian_message_for_mobile(): void
    {
        $this->postJson('/api/v1/login', [
            'email' => 'tenant@blesspos.test',
            'password' => 'wrong-password',
        ])->assertUnauthorized()
            ->assertJsonPath('message', 'Email atau password yang Anda masukkan salah. Silakan coba lagi.');
    }

    public function test_existing_api_session_is_blocked_after_tenant_is_deactivated(): void
    {
        $login = $this->postJson('/api/v1/login', [
            'email' => 'tenant@blesspos.test',
            'password' => 'password',
        ])->assertOk();
        $headers = ['Authorization' => 'Bearer '.$login->json('data.token')];
        DB::table('tenants')
            ->where('slug', 'bless-demo')
            ->update(['status' => 'inactive']);

        $this->getJson('/api/v1/dashboard', $headers)
            ->assertForbidden()
            ->assertJsonPath('message', 'Akun atau tenant tidak aktif.');
    }

    public function test_web_users_and_tenants_can_login_using_is_active_flags(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_active')->default(true);
        });
        Schema::table('tenants', function (Blueprint $table) {
            $table->boolean('is_active')->default(true);
        });
        DB::table('users')->where('email', 'tenant@blesspos.test')->update(['is_active' => true]);
        DB::table('tenants')->where('slug', 'bless-demo')->update(['is_active' => true]);
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('status'));
        Schema::table('tenants', fn (Blueprint $table) => $table->dropColumn('status'));

        $this->postJson('/api/v1/login', [
            'email' => 'tenant@blesspos.test',
            'password' => 'password',
        ])->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.user.status', 'active')
            ->assertJsonPath('data.user.tenant.status', 'active');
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

        $this->getJson('/api/v1/sales/'.$sale->json('data.id'), $headers)
            ->assertOk()
            ->assertJsonPath('data.items.0.product_id', 1)
            ->assertJsonPath('data.items.0.quantity', 2);

        $this->assertSame(50000.0, (float) $sale->json('data.grand_total'));
        $this->assertSame(98.0, (float) DB::table('stock_balances')->where('product_variant_id', 1)->value('quantity_on_hand'));

        $again = $this->postJson('/api/v1/sales', $payload, $headers)
            ->assertOk()
            ->assertJsonPath('message', 'Transaksi sudah tersinkronisasi.');

        $this->assertSame($sale->json('data.id'), $again->json('data.id'));
        $this->assertSame(1, DB::table('sales')->count());
    }

    public function test_shared_website_schema_saves_mobile_sales_as_web_transactions(): void
    {
        $login = $this->postJson('/api/v1/login', [
            'email' => 'tenant@blesspos.test',
            'password' => 'password',
        ])->assertOk();
        $headers = ['Authorization' => 'Bearer '.$login->json('data.token')];
        $tenantId = DB::table('users')->where('email', 'tenant@blesspos.test')->value('tenant_id');
        $productId = DB::table('products')->where('tenant_id', $tenantId)->value('id');

        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('sales');
        Schema::enableForeignKeyConstraints();
        Schema::table('products', function (Blueprint $table) {
            $table->decimal('selling_price', 15, 2)->default(0);
            $table->integer('stock')->default(0);
        });
        DB::table('products')->where('id', $productId)->update([
            'selling_price' => 100,
            'stock' => 10,
        ]);
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->unsignedBigInteger('cashier_id')->nullable();
            $table->unsignedBigInteger('employee_id')->nullable();
            $table->string('invoice_number')->unique();
            $table->string('local_id', 100)->nullable();
            $table->string('device_identifier', 100)->nullable();
            $table->string('reference_number', 150)->nullable();
            $table->decimal('subtotal', 15, 2);
            $table->decimal('discount', 15, 2)->default(0);
            $table->decimal('tax', 15, 2)->default(0);
            $table->decimal('service_fee', 15, 2)->default(0);
            $table->decimal('total', 15, 2);
            $table->decimal('paid_amount', 15, 2);
            $table->decimal('change_amount', 15, 2)->default(0);
            $table->string('payment_method');
            $table->string('status');
            $table->timestamps();
            $table->unique(['tenant_id', 'local_id']);
        });
        Schema::create('transaction_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('transaction_id');
            $table->unsignedBigInteger('product_id')->nullable();
            $table->string('product_name');
            $table->integer('quantity');
            $table->decimal('unit_price', 15, 2);
            $table->decimal('subtotal', 15, 2);
            $table->timestamps();
        });

        $payload = [
            'outlet_id' => $tenantId,
            'items' => [[
                'product_id' => $productId,
                'variant_id' => $productId,
                'quantity' => 2,
            ]],
            'payment_method' => 'Tunai',
            'paid_amount' => 250,
            'local_id' => 'shared-web-sale-1',
        ];

        $sale = $this->postJson('/api/v1/sales', $payload, $headers)
            ->assertCreated()
            ->assertJsonPath('data.total', 200);
        $this->assertSame(8, (int) DB::table('products')->where('id', $productId)->value('stock'));

        Schema::shouldReceive('hasTable')->with('sales')->andReturn(false);
        $this->getJson('/api/v1/dashboard', $headers)
            ->assertOk()
            ->assertJsonPath('data.transactions_today', 1)
            ->assertJsonPath('data.outlet_count', 1);
        $this->getJson('/api/v1/sales', $headers)
            ->assertOk()
            ->assertJsonFragment([
                'invoice_number' => $sale->json('data.invoice_number'),
                'grand_total' => 200,
            ]);
        $this->getJson('/api/v1/sales/'.$sale->json('data.id'), $headers)
            ->assertOk()
            ->assertJsonPath('data.items.0.product_id', $productId)
            ->assertJsonPath('data.items.0.quantity', 2);
        $this->getJson(
            '/api/v1/reports?from='.now()->toDateString().'&to='.now()->toDateString(),
            $headers
        )->assertOk()
            ->assertJsonPath('data.transaction_count', 1)
            ->assertJsonPath('data.gross_sales', 200);

        $this->postJson('/api/v1/sales', $payload, $headers)
            ->assertOk()
            ->assertJsonPath('message', 'Transaksi sudah tersinkronisasi.');
        $this->assertSame(1, DB::table('transactions')->count());
        $this->assertSame(1, DB::table('transaction_items')->count());

        $oversell = $payload;
        $oversell['local_id'] = 'shared-web-sale-oversell';
        $oversell['items'] = [
            ['product_id' => $productId, 'quantity' => 5],
            ['product_id' => $productId, 'quantity' => 5],
        ];
        $this->postJson('/api/v1/sales', $oversell, $headers)
            ->assertUnprocessable();
        $this->assertSame(8, (int) DB::table('products')->where('id', $productId)->value('stock'));
        $this->assertSame(1, DB::table('transactions')->count());
    }

    public function test_shared_website_schema_uses_tenant_as_outlet_and_reads_website_products(): void
    {
        $login = $this->postJson('/api/v1/login', [
            'email' => 'tenant@blesspos.test',
            'password' => 'password',
        ])->assertOk();
        $headers = ['Authorization' => 'Bearer '.$login->json('data.token')];
        $tenantId = DB::table('users')->where('email', 'tenant@blesspos.test')->value('tenant_id');
        $productId = DB::table('products')->where('tenant_id', $tenantId)->value('id');

        Schema::table('products', function (Blueprint $table) {
            $table->decimal('selling_price', 15, 2)->default(0);
            $table->decimal('cost_price', 15, 2)->default(0);
            $table->integer('stock')->default(0);
            $table->string('sku')->nullable();
        });
        DB::table('products')->where('id', $productId)->update([
            'selling_price' => 12500,
            'cost_price' => 8000,
            'stock' => 6,
        ]);
        Schema::shouldReceive('hasTable')->with('outlets')->andReturn(false);
        Schema::shouldReceive('hasTable')->with('product_variants')->andReturn(false);
        Schema::shouldReceive('hasColumn')->with('products', 'sku')->andReturn(true);
        Schema::shouldReceive('hasColumn')->with('products', 'category_id')->andReturn(true);
        Schema::shouldReceive('hasColumn')->with('products', 'barcode')->andReturn(false);
        Schema::shouldReceive('hasColumn')->with('products', 'cost_price')->andReturn(true);
        Schema::shouldReceive('hasColumn')->with('products', 'stock')->andReturn(true);
        Schema::shouldReceive('hasColumn')->with('products', 'minimum_stock')->andReturn(false);

        $this->getJson('/api/v1/outlets', $headers)
            ->assertOk()
            ->assertJsonPath('data.0.id', $tenantId)
            ->assertJsonPath('data.0.name', 'Bless Demo');

        $this->getJson("/api/v1/outlets/{$tenantId}/products", $headers)
            ->assertOk()
            ->assertJsonFragment([
                'id' => $productId,
                'variant_id' => $productId,
                'selling_price' => 12500,
                'stock' => 6,
            ]);

        $created = $this->postJson('/api/v1/products', [
            'outlet_id' => $tenantId,
            'name' => 'Produk dari Mobile',
            'variant_name' => 'Reguler',
            'sku' => 'MOBILE-PRODUCT-1',
            'selling_price' => 15000,
            'cost_price' => 9000,
            'opening_stock' => 5,
        ], $headers)->assertCreated();
        $this->assertSame(
            5,
            (int) DB::table('products')->where('id', $created->json('data.id'))->value('stock')
        );
    }

    public function test_employee_management_lists_website_employees_without_pin(): void
    {
        $login = $this->postJson('/api/v1/login', [
            'email' => 'tenant@blesspos.test',
            'password' => 'password',
        ])->assertOk();
        $headers = ['Authorization' => 'Bearer '.$login->json('data.token')];
        $tenantId = DB::table('users')->where('email', 'tenant@blesspos.test')->value('tenant_id');

        Schema::table('employees', function (Blueprint $table) {
            $table->string('position')->nullable();
            $table->date('hire_date')->nullable();
            $table->boolean('is_active')->default(true);
        });
        Schema::table('attendances', function (Blueprint $table) {
            $table->dateTime('clock_in')->nullable();
            $table->dateTime('clock_out')->nullable();
        });
        DB::table('employees')->where('id', 1)->update([
            'position' => 'Kasir',
            'is_active' => true,
        ]);
        DB::table('employees')->insert([
            'tenant_id' => $tenantId,
            'outlet_id' => $tenantId,
            'employee_code' => 'WEB-EMP-2',
            'name' => 'Karyawan tanpa PIN',
            'position' => 'SPV',
            'status' => 'active',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $attendanceAt = now()->startOfSecond();
        DB::table('attendances')->insert([
            'tenant_id' => $tenantId,
            'outlet_id' => $tenantId,
            'employee_id' => 1,
            'attendance_date' => $attendanceAt->toDateString(),
            'check_in_at' => $attendanceAt,
            'clock_in' => $attendanceAt,
            'status' => 'present',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        Schema::shouldReceive('hasColumn')->with('employees', 'outlet_id')->andReturn(false);
        Schema::shouldReceive('hasColumn')->with('attendances', 'outlet_id')->andReturn(false);

        $this->getJson("/api/v1/outlets/{$tenantId}/employees?manage=true", $headers)
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonFragment([
                'name' => 'Karyawan tanpa PIN',
                'mobile_pin_enabled' => false,
            ]);
        $this->getJson("/api/v1/outlets/{$tenantId}/employees", $headers)
            ->assertOk()
            ->assertJsonCount(1, 'data');
        $this->getJson(
            "/api/v1/outlets/{$tenantId}/attendances?date=".$attendanceAt->toDateString(),
            $headers
        )->assertOk()
            ->assertJsonPath('data.0.employee_id', 1)
            ->assertJsonPath('data.0.check_in_at', $attendanceAt->format('Y-m-d H:i:s'));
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
