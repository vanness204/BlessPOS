<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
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
        $productId = DB::table('products')->orderBy('name')->value('id');
        DB::table('products')->where('id', $productId)->update([
            'image_path' => 'products/sample.jpg',
        ]);
        config(['services.website_url' => 'https://blesspos.example']);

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
            ->assertJsonPath('data.0.stock', 100)
            ->assertJsonPath('data.0.image_url', 'https://blesspos.example/storage/products/sample.jpg');
    }

    public function test_tenant_can_login_to_mobile_api_with_username(): void
    {
        DB::table('users')
            ->where('email', 'tenant@blesspos.test')
            ->update(['username' => 'tenant-kedai']);

        $this->postJson('/api/v1/login', [
            'identifier' => 'tenant-kedai',
            'password' => 'password',
        ])->assertOk()
            ->assertJsonPath('data.user.username', 'tenant-kedai')
            ->assertJsonPath('data.user.email', 'tenant@blesspos.test');
    }

    public function test_tenant_can_view_plans_and_submit_a_cash_payment_request_for_admin_review(): void
    {
        config(['services.subscription_payment' => [
            'bank_name' => 'Bank Demo',
            'account_name' => 'Bless POS',
            'account_number' => '1234567890',
        ]]);
        $login = $this->postJson('/api/v1/login', [
            'email' => 'tenant@blesspos.test',
            'password' => 'password',
        ])->assertOk();
        $headers = ['Authorization' => 'Bearer '.$login->json('data.token')];

        $this->getJson('/api/v1/subscription', $headers)
            ->assertOk()
            ->assertJsonPath('data.payment_methods.cash', true)
            ->assertJsonPath('data.payment_methods.bank_transfer', true)
            ->assertJsonPath('data.bank_account.account_number', '1234567890')
            ->assertJsonPath('data.plans.0.name', 'Bless POS All in One');

        $planId = DB::table('subscription_plans')->where('is_active', true)->value('id');
        $this->postJson('/api/v1/subscription/requests', [
            'plan_id' => $planId,
            'payment_method' => 'bank_transfer',
        ], $headers)->assertUnprocessable()
            ->assertJsonValidationErrors('reference_number');

        config(['services.subscription_payment' => [
            'bank_name' => null,
            'account_name' => null,
            'account_number' => null,
        ]]);
        $this->postJson('/api/v1/subscription/requests', [
            'plan_id' => $planId,
            'payment_method' => 'bank_transfer',
            'reference_number' => 'TRF-12345',
        ], $headers)->assertUnprocessable()
            ->assertJsonValidationErrors('payment_method');

        $this->postJson('/api/v1/subscription/requests', [
            'plan_id' => $planId,
            'payment_method' => 'cash',
        ], $headers)
            ->assertCreated()
            ->assertJsonPath('data.status', 'pending');

        $this->postJson('/api/v1/subscription/requests', [
            'plan_id' => $planId,
            'payment_method' => 'cash',
        ], $headers)->assertStatus(409);
    }

    public function test_user_endpoint_returns_the_profile_image_url_when_available(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('avatar_path')->nullable();
        });
        DB::table('users')
            ->where('email', 'tenant@blesspos.test')
            ->update([
                'avatar_path' => 'avatars/cashier.jpg',
                'username' => 'tenant-kedai',
            ]);
        config(['services.website_url' => 'https://blesspos.example']);

        $login = $this->postJson('/api/v1/login', [
            'email' => 'tenant@blesspos.test',
            'password' => 'password',
        ])->assertOk();
        $headers = ['Authorization' => 'Bearer '.$login->json('data.token')];

        $this->getJson('/api/v1/user', $headers)
            ->assertOk()
            ->assertJsonPath(
                'data.avatar_url',
                'https://blesspos.example/storage/avatars/cashier.jpg'
            )
            ->assertJsonPath('data.username', 'tenant-kedai');
    }

    public function test_mobile_user_can_update_profile_and_upload_or_remove_avatar(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'phone')) {
                $table->string('phone', 30)->nullable();
            }
            if (! Schema::hasColumn('users', 'avatar_path')) {
                $table->string('avatar_path')->nullable();
            }
        });
        Storage::fake('website_public');
        config(['services.website_url' => 'https://blesspos.example']);
        DB::table('users')
            ->where('email', 'tenant@blesspos.test')
            ->update(['email_verified_at' => now()]);

        $login = $this->postJson('/api/v1/login', [
            'email' => 'tenant@blesspos.test',
            'password' => 'password',
        ])->assertOk();
        $headers = [
            'Authorization' => 'Bearer '.$login->json('data.token'),
            'Accept' => 'application/json',
        ];

        $response = $this->post('/api/v1/user/profile', [
            'name' => 'Pemilik Baru',
            'email' => 'pemilik.baru@blesspos.test',
            'phone' => '08123456789',
            'avatar' => UploadedFile::fake()->image('profile.png'),
        ], $headers)->assertOk()
            ->assertJsonPath('data.name', 'Pemilik Baru')
            ->assertJsonPath('data.email', 'pemilik.baru@blesspos.test')
            ->assertJsonPath('data.phone', '08123456789');

        $avatarPath = DB::table('users')
            ->where('email', 'pemilik.baru@blesspos.test')
            ->value('avatar_path');
        $this->assertStringStartsWith('avatars/', $avatarPath);
        $this->assertSame(
            'https://blesspos.example/storage/'.$avatarPath,
            $response->json('data.avatar_url')
        );
        Storage::disk('website_public')->assertExists($avatarPath);
        $this->assertNull(DB::table('users')
            ->where('email', 'pemilik.baru@blesspos.test')
            ->value('email_verified_at'));

        $this->post('/api/v1/user/profile', [
            'name' => 'Pemilik Baru',
            'email' => 'pemilik.baru@blesspos.test',
            'phone' => '08123456789',
            'remove_avatar' => '1',
        ], $headers)->assertOk()
            ->assertJsonPath('data.avatar_url', null);
        Storage::disk('website_public')->assertMissing($avatarPath);
    }

    public function test_tenant_can_select_active_tenants_with_the_same_contact_email(): void
    {
        $secondTenantId = DB::table('tenants')->insertGetId([
            'name' => 'Tenant Serika',
            'slug' => 'tenant-serika',
            'email' => 'tenant@blesspos.test',
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $secondOutletId = DB::table('outlets')->insertGetId([
            'tenant_id' => $secondTenantId,
            'name' => 'Tenant Serika',
            'code' => 'SERIKA',
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('tenants')->insert([
            'name' => 'Tenant Nonaktif',
            'slug' => 'tenant-nonaktif',
            'email' => 'tenant@blesspos.test',
            'status' => 'inactive',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $login = $this->postJson('/api/v1/login', [
            'email' => 'tenant@blesspos.test',
            'password' => 'password',
        ])->assertOk();
        $headers = ['Authorization' => 'Bearer '.$login->json('data.token')];

        $this->getJson('/api/v1/outlets', $headers)
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonFragment(['name' => 'Tenant Serika']);

        $this->getJson('/api/v1/outlets/'.$secondOutletId.'/employees', [
            ...$headers,
            'X-Tenant-ID' => (string) $secondTenantId,
        ])->assertOk();
    }

    public function test_foodcourt_admin_can_load_all_tenants_as_outlets(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->unsignedBigInteger('foodcourt_id')->nullable();
        });
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedBigInteger('foodcourt_id')->nullable();
        });
        if (! Schema::hasTable('foodcourts')) {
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
            ->assertJsonPath('message', 'Username/email atau password yang Anda masukkan salah. Silakan coba lagi.');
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
        $tableId = DB::table('dining_tables')->insertGetId([
            'tenant_id' => 1,
            'outlet_id' => 1,
            'floor' => 'Lantai 1',
            'table_number' => 'A-01',
            'capacity' => 4,
            'qr_token' => str_repeat('b', 64),
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $sessionId = DB::table('table_sessions')->insertGetId([
            'tenant_id' => 1,
            'dining_table_id' => $tableId,
            'customer_count' => 2,
            'status' => 'open',
            'opened_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $payload = [
            'outlet_id' => 1,
            'employee_id' => 1,
            'table_session_id' => $sessionId,
            'items' => [[
                'product_id' => 1,
                'variant_id' => 1,
                'quantity' => 2,
                'note' => 'Tanpa cabai',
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
            ->assertJsonPath('data.items.0.quantity', 2)
            ->assertJsonPath('data.items.0.note', 'Tanpa cabai');

        $this->assertSame(50000.0, (float) $sale->json('data.grand_total'));
        $this->assertSame(98.0, (float) DB::table('stock_balances')->where('product_variant_id', 1)->value('quantity_on_hand'));
        $this->assertSame($sessionId, (int) DB::table('sales')->where('id', $sale->json('data.id'))->value('table_session_id'));
        $this->assertSame(50000.0, (float) DB::table('table_sessions')->where('id', $sessionId)->value('total_amount'));

        $again = $this->postJson('/api/v1/sales', $payload, $headers)
            ->assertOk()
            ->assertJsonPath('message', 'Transaksi sudah tersinkronisasi.');

        $this->assertSame($sale->json('data.id'), $again->json('data.id'));
        $this->assertSame(1, DB::table('sales')->count());
    }

    public function test_qr_order_payment_creates_a_sale_and_cannot_be_charged_twice(): void
    {
        $login = $this->postJson('/api/v1/login', [
            'email' => 'tenant@blesspos.test',
            'password' => 'password',
        ])->assertOk();
        $headers = ['Authorization' => 'Bearer '.$login->json('data.token')];
        $tableId = DB::table('dining_tables')->insertGetId([
            'tenant_id' => 1,
            'outlet_id' => 1,
            'floor' => 'Lantai 1',
            'table_number' => 'QR-01',
            'capacity' => 4,
            'qr_token' => str_repeat('e', 64),
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $sessionId = DB::table('table_sessions')->insertGetId([
            'tenant_id' => 1,
            'dining_table_id' => $tableId,
            'customer_count' => 2,
            'status' => 'open',
            'opened_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $orderId = DB::table('customer_qr_orders')->insertGetId([
            'tenant_id' => 1,
            'dining_table_id' => $tableId,
            'table_session_id' => $sessionId,
            'order_number' => 'QR-PAID-TEST',
            'customer_name' => 'Pelanggan',
            'status' => 'accepted',
            'total_amount' => 24000,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('customer_qr_order_items')->insert([
            'customer_qr_order_id' => $orderId,
            'product_id' => 1,
            'product_name' => 'Nasi Goreng',
            'quantity' => 2,
            'unit_price' => 12000,
            'line_total' => 24000,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $payload = [
            'outlet_id' => 1,
            'employee_id' => 1,
            'qr_order_id' => $orderId,
            'items' => [[
                'product_id' => 1,
                'quantity' => 2,
            ]],
            'payment_method' => 'Tunai',
            'paid_amount' => 24000,
            'local_id' => 'mobile-qr-payment-1',
        ];
        $sale = $this->postJson('/api/v1/sales', $payload, $headers)
            ->assertCreated()
            ->assertJsonPath('data.grand_total', 24000);

        $this->assertDatabaseHas('customer_qr_orders', [
            'id' => $orderId,
            'payment_status' => 'paid',
            'transaction_id' => $sale->json('data.id'),
        ]);
        $this->assertSame(12000.0, (float) DB::table('sale_items')
            ->where('sale_id', $sale->json('data.id'))
            ->value('unit_price'));
        $this->assertSame(98.0, (float) DB::table('stock_balances')
            ->where('product_variant_id', 1)
            ->value('quantity_on_hand'));

        $this->postJson('/api/v1/sales', $payload, $headers)
            ->assertOk()
            ->assertJsonPath('message', 'Pesanan QR sudah dibayar.');
        $this->assertSame(1, DB::table('sales')->count());
        $this->assertSame(98.0, (float) DB::table('stock_balances')
            ->where('product_variant_id', 1)
            ->value('quantity_on_hand'));
        $this->patchJson(
            '/api/v1/outlets/1/qr-orders/'.$orderId.'/status',
            ['status' => 'rejected'],
            $headers
        )->assertUnprocessable();
    }

    public function test_mobile_staff_can_open_move_and_close_a_tenant_scoped_table_session(): void
    {
        $login = $this->postJson('/api/v1/login', [
            'email' => 'tenant@blesspos.test',
            'password' => 'password',
        ])->assertOk();
        $headers = ['Authorization' => 'Bearer '.$login->json('data.token')];
        $tableIds = [];
        foreach (['A-01', 'A-02'] as $index => $number) {
            $tableIds[] = DB::table('dining_tables')->insertGetId([
                'tenant_id' => 1,
                'outlet_id' => 1,
                'floor' => 'Lantai 1',
                'table_number' => $number,
                'capacity' => 4,
                'qr_token' => str_repeat($index === 0 ? 'c' : 'd', 64),
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $this->getJson('/api/v1/outlets/1/tables', $headers)
            ->assertOk()
            ->assertJsonPath('data.0.is_occupied', false);

        $opened = $this->postJson('/api/v1/tables/'.$tableIds[0].'/sessions', [
            'outlet_id' => 1,
            'customer_count' => 2,
        ], $headers)->assertCreated()
            ->assertJsonPath('data.customer_count', 2);
        $sessionId = $opened->json('data.id');

        $this->postJson('/api/v1/tables/'.$tableIds[0].'/sessions', [
            'outlet_id' => 1,
            'customer_count' => 1,
        ], $headers)->assertStatus(409);

        $this->postJson('/api/v1/table-sessions/'.$sessionId.'/move', [
            'outlet_id' => 1,
            'table_id' => $tableIds[1],
        ], $headers)->assertOk()
            ->assertJsonPath('data.dining_table_id', $tableIds[1]);

        $this->postJson('/api/v1/table-sessions/'.$sessionId.'/close', [], $headers)
            ->assertOk();

        $qrOrderId = DB::table('customer_qr_orders')->insertGetId([
            'tenant_id' => 1,
            'dining_table_id' => $tableIds[1],
            'table_session_id' => $sessionId,
            'order_number' => 'QR-MOBILE-TEST',
            'customer_name' => 'Pelanggan QR',
            'status' => 'pending',
            'total_amount' => 24000,
            'notes' => 'Tidak pedas',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        if (! Schema::hasColumn('customer_qr_order_items', 'note')) {
            Schema::table('customer_qr_order_items', function (Blueprint $table) {
                $table->text('note')->nullable();
            });
        }
        DB::table('customer_qr_order_items')->insert([
            'customer_qr_order_id' => $qrOrderId,
            'product_id' => 1,
            'product_name' => 'Nasi Goreng',
            'quantity' => 2,
            'unit_price' => 12000,
            'line_total' => 24000,
            'note' => 'Tanpa cabai',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->getJson('/api/v1/outlets/1/tables', $headers)
            ->assertOk()
            ->assertJsonPath('data.1.is_occupied', false)
            ->assertJsonPath('data.1.active_qr_orders', 1)
            ->assertJsonPath('data.1.qr_orders.0.order_number', 'QR-MOBILE-TEST')
            ->assertJsonPath('data.1.qr_orders.0.payment_status', 'unpaid')
            ->assertJsonPath('data.1.qr_orders.0.items.0.product_id', 1)
            ->assertJsonPath('data.1.qr_orders.0.items.0.product_name', 'Nasi Goreng')
            ->assertJsonPath('data.1.qr_orders.0.items.0.line_total', 24000)
            ->assertJsonPath('data.1.qr_orders.0.items.0.note', 'Tanpa cabai')
            ->assertJsonPath('data.1.qr_orders.0.notes', 'Tidak pedas');

        $this->patchJson(
            '/api/v1/outlets/1/qr-orders/'.$qrOrderId.'/status',
            ['status' => 'accepted'],
            $headers
        )->assertOk()
            ->assertJsonPath('data.status', 'accepted');
        $this->patchJson(
            '/api/v1/outlets/1/qr-orders/'.$qrOrderId.'/status',
            ['status' => 'preparing'],
            $headers
        )->assertOk()
            ->assertJsonPath('data.status', 'preparing');
        $this->patchJson(
            '/api/v1/outlets/1/qr-orders/'.$qrOrderId.'/status',
            ['status' => 'pending'],
            $headers
        )->assertUnprocessable();
        $this->patchJson(
            '/api/v1/outlets/999/qr-orders/'.$qrOrderId.'/status',
            ['status' => 'ready'],
            $headers
        )->assertNotFound();

        $this->getJson('/api/v1/outlets/999/tables', $headers)->assertNotFound();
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

        $tableId = DB::table('dining_tables')->insertGetId([
            'tenant_id' => $tenantId,
            'outlet_id' => $tenantId,
            'floor' => 'Lantai QR',
            'table_number' => 'QR-WEB-01',
            'capacity' => 4,
            'qr_token' => str_repeat('f', 64),
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $qrOrderId = DB::table('customer_qr_orders')->insertGetId([
            'tenant_id' => $tenantId,
            'dining_table_id' => $tableId,
            'order_number' => 'QR-WEB-PAID',
            'customer_name' => 'Pelanggan Website',
            'status' => 'accepted',
            'total_amount' => 100,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('customer_qr_order_items')->insert([
            'customer_qr_order_id' => $qrOrderId,
            'product_id' => $productId,
            'product_name' => 'Produk Website',
            'quantity' => 1,
            'unit_price' => 100,
            'line_total' => 100,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $qrPaymentPayload = [
            'outlet_id' => $tenantId,
            'qr_order_id' => $qrOrderId,
            'items' => [['product_id' => $productId, 'quantity' => 1]],
            'payment_method' => 'Tunai',
            'paid_amount' => 100,
            'local_id' => 'shared-web-qr-payment-1',
        ];
        $qrSale = $this->postJson('/api/v1/sales', $qrPaymentPayload, $headers)
            ->assertCreated()
            ->assertJsonPath('data.total', 100);
        $this->assertDatabaseHas('customer_qr_orders', [
            'id' => $qrOrderId,
            'payment_status' => 'paid',
            'transaction_id' => $qrSale->json('data.id'),
        ]);
        $this->assertSame(7, (int) DB::table('products')->where('id', $productId)->value('stock'));
        $this->postJson('/api/v1/sales', $qrPaymentPayload, $headers)
            ->assertOk()
            ->assertJsonPath('message', 'Pesanan QR sudah dibayar.');
        $this->assertSame(2, DB::table('transactions')->count());

        Schema::shouldReceive('hasTable')->with('sales')->andReturn(false);
        Schema::shouldReceive('hasColumn')
            ->with('transaction_items', 'note')
            ->andReturn(false);
        $this->getJson('/api/v1/dashboard', $headers)
            ->assertOk()
            ->assertJsonPath('data.transactions_today', 2)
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
            ->assertJsonPath('data.transaction_count', 2)
            ->assertJsonPath('data.gross_sales', 300);

        $this->postJson('/api/v1/sales', $payload, $headers)
            ->assertOk()
            ->assertJsonPath('message', 'Transaksi sudah tersinkronisasi.');
        $this->assertSame(2, DB::table('transactions')->count());
        $this->assertSame(2, DB::table('transaction_items')->count());

        $oversell = $payload;
        $oversell['local_id'] = 'shared-web-sale-oversell';
        $oversell['items'] = [
            ['product_id' => $productId, 'quantity' => 5],
            ['product_id' => $productId, 'quantity' => 5],
        ];
        $this->postJson('/api/v1/sales', $oversell, $headers)
            ->assertUnprocessable();
        $this->assertSame(7, (int) DB::table('products')->where('id', $productId)->value('stock'));
        $this->assertSame(2, DB::table('transactions')->count());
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

        $inventory = $this->getJson('/api/v1/outlets/1/inventory', $headers);
        $inventory->dump();
        $inventory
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
        $this->postJson('/api/v1/purchases/'.$purchase->json('data.id').'/payment', [
            'amount' => 120000,
            'reference_number' => 'PAY-TEST',
        ], $headers)->assertOk();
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

    public function test_mobile_reads_website_suppliers_reservations_and_gift_cards(): void
    {
        $login = $this->postJson('/api/v1/login', [
            'email' => 'tenant@blesspos.test',
            'password' => 'password',
        ])->assertOk();
        $headers = ['Authorization' => 'Bearer '.$login->json('data.token')];

        if (! Schema::hasColumn('suppliers', 'contact_name')) {
            Schema::table('suppliers', fn (Blueprint $table) => $table->string('contact_name')->nullable());
        }
        DB::table('suppliers')->insert([
            'tenant_id' => 1,
            'name' => 'Supplier Website',
            'contact_name' => 'Kontak Website',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('reservations')->insert([
            'tenant_id' => 1,
            'outlet_id' => 1,
            'customer_name' => 'Reservasi Website',
            'reservation_at' => now(),
            'guest_count' => 2,
            'status' => 'pending',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('gift_cards')->insert([
            'tenant_id' => 1,
            'outlet_id' => 1,
            'code' => 'WEB-GIFT-1',
            'initial_balance' => 50000,
            'balance' => 40000,
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Schema::shouldReceive('hasColumn')->with('suppliers', 'deleted_at')->andReturn(false);
        Schema::shouldReceive('hasColumn')->with('suppliers', 'code')->andReturn(false);
        Schema::shouldReceive('hasColumn')->with('suppliers', 'phone')->andReturn(true);
        Schema::shouldReceive('hasColumn')->with('suppliers', 'email')->andReturn(true);
        Schema::shouldReceive('hasColumn')->with('suppliers', 'address')->andReturn(true);
        Schema::shouldReceive('hasColumn')->with('suppliers', 'contact_person')->andReturn(false);
        Schema::shouldReceive('hasColumn')->with('suppliers', 'contact_name')->andReturn(true);
        Schema::shouldReceive('hasColumn')->with('suppliers', 'is_active')->andReturn(false);
        Schema::shouldReceive('hasTable')->with('outlets')->andReturn(false);
        Schema::shouldReceive('hasTable')->with('reservations')->andReturn(true);
        Schema::shouldReceive('hasTable')->with('gift_cards')->andReturn(true);
        Schema::shouldReceive('hasColumn')->with('reservations', 'outlet_id')->andReturn(false);
        Schema::shouldReceive('hasColumn')->with('gift_cards', 'outlet_id')->andReturn(false);

        $this->getJson('/api/v1/suppliers', $headers)
            ->assertOk()
            ->assertJsonFragment([
                'name' => 'Supplier Website',
                'contact_person' => 'Kontak Website',
                'is_active' => 1,
            ]);
        $this->getJson('/api/v1/outlets/1/reservations', $headers)
            ->assertOk()
            ->assertJsonPath('data.0.customer_name', 'Reservasi Website');
        $this->getJson('/api/v1/outlets/1/gift-cards', $headers)
            ->assertOk()
            ->assertJsonPath('data.0.code', 'WEB-GIFT-1')
            ->assertJsonPath('data.0.balance', 40000);
    }

    public function test_mobile_inventory_and_settings_use_website_product_and_tenant_records(): void
    {
        $login = $this->postJson('/api/v1/login', [
            'email' => 'tenant@blesspos.test',
            'password' => 'password',
        ])->assertOk();
        $headers = ['Authorization' => 'Bearer '.$login->json('data.token')];
        $tenantId = DB::table('users')->where('email', 'tenant@blesspos.test')->value('tenant_id');
        $productId = DB::table('products')->where('tenant_id', $tenantId)->value('id');

        Schema::table('products', function (Blueprint $table) {
            if (! Schema::hasColumn('products', 'sku')) {
                $table->string('sku')->nullable();
            }
            if (! Schema::hasColumn('products', 'cost_price')) {
                $table->decimal('cost_price', 15, 2)->default(0);
            }
            if (! Schema::hasColumn('products', 'stock')) {
                $table->integer('stock')->default(0);
            }
            if (! Schema::hasColumn('products', 'minimum_stock')) {
                $table->integer('minimum_stock')->default(0);
            }
        });
        DB::table('products')->where('id', $productId)->update([
            'sku' => 'WEB-1',
            'cost_price' => 100,
            'stock' => 12,
            'minimum_stock' => 2,
        ]);

        Schema::shouldReceive('hasTable')->with('outlets')->andReturn(false);
        Schema::shouldReceive('hasTable')->with('product_variants')->andReturn(false);
        Schema::shouldReceive('hasColumn')->with('products', 'stock')->andReturn(true);
        Schema::shouldReceive('hasColumn')->with('products', 'is_active')->andReturn(true);
        Schema::shouldReceive('hasColumn')->with('products', 'deleted_at')->andReturn(false);
        Schema::shouldReceive('hasColumn')->with('products', 'sku')->andReturn(true);
        Schema::shouldReceive('hasColumn')->with('products', 'cost_price')->andReturn(true);
        Schema::shouldReceive('hasColumn')->with('products', 'minimum_stock')->andReturn(true);
        Schema::shouldReceive('hasColumn')->with('products', 'updated_at')->andReturn(true);
        Schema::shouldReceive('hasColumn')->with('tenants', 'updated_at')->andReturn(true);

        $this->getJson('/api/v1/outlets/1/inventory', $headers)
            ->assertOk()
            ->assertJsonPath('data.tracking_enabled', true)
            ->assertJsonFragment([
                'quantity_on_hand' => 12,
                'product_id' => $productId,
                'variant_id' => $productId,
            ]);
        $this->postJson('/api/v1/outlets/1/inventory/adjustments', [
            'variant_id' => $productId,
            'counted_quantity' => 9,
            'reason' => 'Stok opname',
        ], $headers)
            ->assertCreated()
            ->assertJsonPath('data.quantity_change', -3);
        $this->assertSame(9, (int) DB::table('products')->where('id', $productId)->value('stock'));

        $this->patchJson('/api/v1/outlets/1/settings', [
            'name' => 'Tenant Website Baru',
            'phone' => '08123456789',
        ], $headers)
            ->assertOk()
            ->assertJsonPath('data.outlet.name', 'Tenant Website Baru')
            ->assertJsonPath('data.outlet.phone', '08123456789');
        $this->assertDatabaseHas('tenants', [
            'id' => 1,
            'name' => 'Tenant Website Baru',
        ]);
    }

    public function test_mobile_foodcourt_page_reads_active_website_foodcourts(): void
    {
        Schema::create('foodcourts', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });
        DB::table('foodcourts')->insert([
            'id' => 1,
            'name' => 'Foodcourt Website',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('foodcourts')->insert([
            'id' => 2,
            'name' => 'Foodcourt Terhapus',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
            'deleted_at' => now(),
        ]);
        DB::table('users')->where('email', 'tenant@blesspos.test')
            ->update(['account_type' => 'super_admin']);

        $login = $this->postJson('/api/v1/login', [
            'email' => 'tenant@blesspos.test',
            'password' => 'password',
        ])->assertOk();

        $this->getJson('/api/v1/foodcourts', [
            'Authorization' => 'Bearer '.$login->json('data.token'),
        ])
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Foodcourt Website');
    }

    public function test_mobile_reports_clear_unavailable_website_customer_and_purchase_data(): void
    {
        $login = $this->postJson('/api/v1/login', [
            'email' => 'tenant@blesspos.test',
            'password' => 'password',
        ])->assertOk();
        $headers = ['Authorization' => 'Bearer '.$login->json('data.token')];

        Schema::shouldReceive('hasTable')->with('customers')->andReturn(false);
        Schema::shouldReceive('hasTable')->with('purchases')->andReturn(false);

        $this->getJson('/api/v1/customers', $headers)
            ->assertStatus(501)
            ->assertJsonPath('message', 'Data pelanggan belum tersedia di website.');
        $this->getJson('/api/v1/purchases', $headers)
            ->assertStatus(501)
            ->assertJsonPath('message', 'Data pembelian belum tersedia di website.');
    }

    public function test_employee_status_controls_pin_selection_and_can_be_reactivated(): void
    {
        $login = $this->postJson('/api/v1/login', [
            'email' => 'tenant@blesspos.test',
            'password' => 'password',
        ])->assertOk();
        $headers = ['Authorization' => 'Bearer '.$login->json('data.token')];

        $this->patchJson('/api/v1/outlets/1/employees/1', [
            'is_active' => false,
        ], $headers)
            ->assertOk()
            ->assertJsonPath('data.is_active', false);
        $this->assertDatabaseHas('employees', ['id' => 1, 'status' => 'inactive']);
        $this->getJson('/api/v1/outlets/1/employees', $headers)
            ->assertOk()
            ->assertJsonCount(0, 'data');
        $this->getJson('/api/v1/outlets/1/employees?manage=true', $headers)
            ->assertOk()
            ->assertJsonPath('data.0.is_active', false);
        $this->postJson('/api/v1/outlets/1/employees/1/verify-pin', [
            'pin' => '123456',
        ], $headers)->assertUnprocessable();

        $this->patchJson('/api/v1/outlets/1/employees/1', [
            'is_active' => true,
        ], $headers)
            ->assertOk()
            ->assertJsonPath('data.is_active', true);
        $this->getJson('/api/v1/outlets/1/employees', $headers)
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_employee_status_update_supports_website_is_active_column(): void
    {
        $login = $this->postJson('/api/v1/login', [
            'email' => 'tenant@blesspos.test',
            'password' => 'password',
        ])->assertOk();
        $headers = ['Authorization' => 'Bearer '.$login->json('data.token')];

        Schema::table('employees', function (Blueprint $table) {
            $table->boolean('is_active')->default(true);
        });
        Schema::shouldReceive('hasColumn')->with('employees', 'outlet_id')->andReturn(false);
        Schema::shouldReceive('hasColumn')->with('employees', 'is_active')->andReturn(true);
        Schema::shouldReceive('hasColumn')->with('employees', 'updated_at')->andReturn(true);

        $this->patchJson('/api/v1/outlets/1/employees/1', [
            'is_active' => false,
        ], $headers)
            ->assertOk()
            ->assertJsonPath('data.is_active', false);
        $this->assertDatabaseHas('employees', ['id' => 1, 'is_active' => false]);
    }

    public function test_mobile_can_deactivate_and_reactivate_tenant_customers(): void
    {
        $login = $this->postJson('/api/v1/login', [
            'email' => 'tenant@blesspos.test',
            'password' => 'password',
        ])->assertOk();
        $headers = ['Authorization' => 'Bearer '.$login->json('data.token')];
        $customer = $this->postJson('/api/v1/customers', [
            'name' => 'Pelanggan Mobile',
            'phone' => '08123456789',
            'email' => 'mobile-customer@blesspos.test',
        ], $headers)
            ->assertCreated()
            ->json('data');

        $this->patchJson('/api/v1/customers/'.$customer['id'].'/status', [
            'is_active' => false,
        ], $headers)
            ->assertOk()
            ->assertJsonPath('data.is_active', false);
        $this->assertDatabaseHas('customers', [
            'id' => $customer['id'],
            'tenant_id' => 1,
            'is_active' => false,
        ]);
        $this->patchJson('/api/v1/customers/'.$customer['id'].'/status', [
            'is_active' => true,
        ], $headers)
            ->assertOk()
            ->assertJsonPath('data.is_active', true);
    }

    public function test_website_warehouse_list_does_not_require_outlet_columns(): void
    {
        $login = $this->postJson('/api/v1/login', [
            'email' => 'tenant@blesspos.test',
            'password' => 'password',
        ])->assertOk();
        $headers = ['Authorization' => 'Bearer '.$login->json('data.token')];

        Schema::shouldReceive('hasTable')->with('warehouses')->andReturn(true);
        Schema::shouldReceive('hasTable')->with('outlets')->andReturn(false);
        Schema::shouldReceive('hasColumn')->with('warehouses', 'outlet_id')->andReturn(false);

        $response = $this->getJson('/api/v1/warehouses?outlet_id=1', $headers)
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Gudang Outlet Bless Demo');
        $this->assertArrayNotHasKey('outlet_id', $response->json('data.0'));
    }

    public function test_mobile_can_create_and_receive_purchase_with_website_schema(): void
    {
        $login = $this->postJson('/api/v1/login', [
            'email' => 'tenant@blesspos.test',
            'password' => 'password',
        ])->assertOk();
        $headers = ['Authorization' => 'Bearer '.$login->json('data.token')];
        $tenantId = DB::table('users')->where('email', 'tenant@blesspos.test')->value('tenant_id');
        $productId = DB::table('products')->where('tenant_id', $tenantId)->value('id');

        Schema::table('products', function (Blueprint $table) {
            if (! Schema::hasColumn('products', 'stock')) {
                $table->integer('stock')->default(0);
            }
        });
        DB::table('products')->where('id', $productId)->update(['stock' => 4]);
        $supplierId = DB::table('suppliers')->insertGetId([
            'tenant_id' => $tenantId,
            'name' => 'Supplier Pembelian Website',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('purchase_receipt_items');
        Schema::dropIfExists('purchase_receipts');
        Schema::dropIfExists('purchase_payments');
        Schema::dropIfExists('purchase_items');
        Schema::dropIfExists('purchases');
        Schema::enableForeignKeyConstraints();
        Schema::create('purchases', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->unsignedBigInteger('supplier_id');
            $table->unsignedBigInteger('warehouse_id');
            $table->string('purchase_number')->unique();
            $table->date('purchase_date');
            $table->string('status')->default('ordered');
            $table->string('payment_status')->default('unpaid');
            $table->decimal('total_amount', 18, 2)->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();
        });
        Schema::create('purchase_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('purchase_id');
            $table->unsignedBigInteger('product_id');
            $table->string('product_name');
            $table->unsignedInteger('quantity_ordered');
            $table->unsignedInteger('quantity_received')->default(0);
            $table->decimal('unit_cost', 18, 2)->default(0);
            $table->decimal('subtotal', 18, 2)->default(0);
            $table->timestamps();
        });

        Schema::shouldReceive('hasTable')->with('purchases')->andReturn(true);
        Schema::shouldReceive('hasTable')->with('product_variants')->andReturn(false);
        Schema::shouldReceive('hasColumn')->with('suppliers', 'deleted_at')->andReturn(true);
        Schema::shouldReceive('hasColumn')->with('suppliers', 'is_active')->andReturn(true);
        Schema::shouldReceive('hasColumn')->with('products', 'is_active')->andReturn(true);
        Schema::shouldReceive('hasColumn')->with('products', 'deleted_at')->andReturn(true);

        $purchase = $this->postJson('/api/v1/purchases', [
            'supplier_id' => $supplierId,
            'warehouse_id' => 1,
            'outlet_id' => $tenantId,
            'purchase_date' => now()->toDateString(),
            'items' => [[
                'variant_id' => $productId,
                'quantity' => 3,
                'unit_cost' => 1100,
            ]],
        ], $headers)
            ->assertCreated()
            ->assertJsonPath('data.status', 'ordered');

        $purchaseId = $purchase->json('data.id');
        $details = $this->getJson('/api/v1/purchases/'.$purchaseId, $headers)
            ->assertOk()
            ->assertJsonPath('data.items.0.product_name', DB::table('products')->where('id', $productId)->value('name'));
        $purchaseItemId = $details->json('data.items.0.id');
        $this->postJson('/api/v1/purchases/'.$purchaseId.'/payment', [
            'amount' => 3300,
        ], $headers)->assertOk();
        $this->postJson('/api/v1/purchases/'.$purchaseId.'/receive', [
            'items' => [['purchase_item_id' => $purchaseItemId, 'quantity' => 3]],
        ], $headers)
            ->assertCreated()
            ->assertJsonPath('data.purchase_id', $purchaseId);
        $this->assertSame(7, (int) DB::table('products')->where('id', $productId)->value('stock'));
        $this->assertDatabaseHas('purchases', [
            'id' => $purchaseId,
            'status' => 'received',
        ]);
    }

    public function test_mobile_category_endpoints_support_website_category_columns(): void
    {
        $login = $this->postJson('/api/v1/login', [
            'email' => 'tenant@blesspos.test',
            'password' => 'password',
        ])->assertOk();
        $headers = ['Authorization' => 'Bearer '.$login->json('data.token')];

        Schema::shouldReceive('hasColumn')->with('categories', 'deleted_at')->andReturn(false);
        Schema::shouldReceive('hasColumn')->with('categories', 'sort_order')->andReturn(false);
        Schema::shouldReceive('hasColumn')->with('categories', 'description')->andReturn(false);

        $this->getJson('/api/v1/categories', $headers)->assertOk();
        $this->postJson('/api/v1/categories', [
            'name' => 'Kategori Website',
            'description' => 'Deskripsi tidak tersimpan pada skema website.',
        ], $headers)
            ->assertCreated()
            ->assertJsonPath('data.name', 'Kategori Website');
    }

    public function test_mobile_attendance_uses_website_employee_and_clock_columns(): void
    {
        $login = $this->postJson('/api/v1/login', [
            'email' => 'tenant@blesspos.test',
            'password' => 'password',
        ])->assertOk();
        $headers = ['Authorization' => 'Bearer '.$login->json('data.token')];

        Schema::table('employees', function (Blueprint $table) {
            if (! Schema::hasColumn('employees', 'position')) {
                $table->string('position')->nullable();
            }
            if (! Schema::hasColumn('employees', 'hire_date')) {
                $table->date('hire_date')->nullable();
            }
            if (! Schema::hasColumn('employees', 'is_active')) {
                $table->boolean('is_active')->default(true);
            }
        });
        Schema::dropIfExists('attendances');
        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->unsignedBigInteger('employee_id');
            $table->date('attendance_date');
            $table->dateTime('clock_in')->nullable();
            $table->dateTime('clock_out')->nullable();
            $table->string('status');
            $table->timestamps();
        });
        DB::table('employees')->where('id', 1)->update([
            'position' => 'Kasir Web',
            'is_active' => true,
        ]);
        Schema::shouldReceive('hasColumn')->with('employees', 'outlet_id')->andReturn(false);
        Schema::shouldReceive('hasColumn')->with('employees', 'is_active')->andReturn(true);
        Schema::shouldReceive('hasColumn')->with('attendances', 'outlet_id')->andReturn(false);

        $this->getJson('/api/v1/outlets/1/employees?manage=true', $headers)
            ->assertOk()
            ->assertJsonPath('data.0.position', 'Kasir Web')
            ->assertJsonPath('data.0.is_active', true);
        $checkIn = now()->startOfSecond()->format('Y-m-d H:i:s');
        $this->postJson('/api/v1/outlets/1/attendances', [
            'employee_id' => 1,
            'attendance_date' => now()->toDateString(),
            'check_in_at' => $checkIn,
            'status' => 'present',
        ], $headers)
            ->assertCreated()
            ->assertJsonPath('data.employee_id', 1)
            ->assertJsonPath('data.check_in_at', $checkIn);
    }

    public function test_reservation_arrival_and_seating_are_tenant_scoped(): void
    {
        $login = $this->postJson('/api/v1/login', [
            'email' => 'tenant@blesspos.test',
            'password' => 'password',
        ])->assertOk();
        $headers = ['Authorization' => 'Bearer '.$login->json('data.token')];

        $reservation = $this->postJson('/api/v1/outlets/1/reservations', [
            'customer_name' => 'Tamu Datang',
            'reservation_at' => now()->addHour()->format('Y-m-d H:i:s'),
            'guest_count' => 2,
        ], $headers)->assertCreated();

        $this->postJson('/api/v1/outlets/1/reservations/'.$reservation->json('data.id').'/arrive', [], $headers)
            ->assertOk()
            ->assertJsonPath('data.status', 'arrived');
        $this->postJson('/api/v1/outlets/1/reservations/'.$reservation->json('data.id').'/seat', [], $headers)
            ->assertOk()
            ->assertJsonPath('data.status', 'seated');
        $this->getJson('/api/v1/outlets/999/reservations/'.$reservation->json('data.id'), $headers)
            ->assertNotFound();
    }

    public function test_loyalty_earn_redeem_gift_card_and_voucher_claim_use(): void
    {
        $login = $this->postJson('/api/v1/login', [
            'email' => 'tenant@blesspos.test',
            'password' => 'password',
        ])->assertOk();
        $headers = ['Authorization' => 'Bearer '.$login->json('data.token')];
        $customerId = DB::table('customers')->insertGetId([
            'tenant_id' => 1,
            'code' => 'CUS-LOYAL',
            'name' => 'Pelanggan Loyal',
            'opening_balance' => 0,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->postJson('/api/v1/loyalty/earn', [
            'customer_id' => $customerId,
            'points' => 120,
        ], $headers)->assertCreated()->assertJsonPath('data.points_balance', 120);
        $this->postJson('/api/v1/loyalty/redeem', [
            'customer_id' => $customerId,
            'points' => 20,
        ], $headers)->assertOk()->assertJsonPath('data.points_balance', 100);

        $giftCard = $this->postJson('/api/v1/outlets/1/gift-cards', [
            'recipient_name' => 'Penerima',
            'initial_balance' => 50000,
        ], $headers)->assertCreated();
        $this->postJson('/api/v1/outlets/1/gift-cards/'.$giftCard->json('data.id').'/claim', [
            'customer_id' => $customerId,
        ], $headers)->assertOk();
        $used = $this->postJson('/api/v1/outlets/1/gift-cards/use', [
            'code' => $giftCard->json('data.code'),
            'amount' => 15000,
            'customer_id' => $customerId,
        ], $headers)->assertOk();
        $this->assertSame(35000.0, (float) $used->json('data.balance'));

        $discountId = DB::table('discounts')->insertGetId([
            'tenant_id' => 1,
            'name' => 'Voucher Test',
            'code' => 'HEMAT10',
            'type' => 'percentage',
            'value' => 10,
            'minimum_purchase' => 10000,
            'maximum_discount' => 50000,
            'used_count' => 0,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->postJson('/api/v1/vouchers/claim', [
            'code' => 'HEMAT10',
            'customer_id' => $customerId,
        ], $headers)->assertCreated();
        $this->postJson('/api/v1/vouchers/use', [
            'code' => 'HEMAT10',
            'customer_id' => $customerId,
            'purchase_amount' => 50000,
        ], $headers)
            ->assertOk()
            ->assertJsonPath('data.discount_amount', 5000)
            ->assertJsonPath('data.final_amount', 45000);
        $this->assertSame(1, DB::table('discounts')->where('id', $discountId)->value('used_count'));
    }

    public function test_purchase_receipt_requires_confirmed_payment_and_late_attendance_needs_report(): void
    {
        $login = $this->postJson('/api/v1/login', [
            'email' => 'tenant@blesspos.test',
            'password' => 'password',
        ])->assertOk();
        $headers = ['Authorization' => 'Bearer '.$login->json('data.token')];
        $supplierId = DB::table('suppliers')->insertGetId([
            'tenant_id' => 1,
            'name' => 'Supplier Payment Gate',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $purchase = $this->postJson('/api/v1/purchases', [
            'supplier_id' => $supplierId,
            'warehouse_id' => 1,
            'outlet_id' => 1,
            'purchase_date' => now()->toDateString(),
            'items' => [['variant_id' => 1, 'quantity' => 2, 'unit_cost' => 10000]],
        ], $headers)->assertCreated();
        $purchaseItemId = DB::table('purchase_items')->where('purchase_id', $purchase->json('data.id'))->value('id');

        $this->postJson('/api/v1/purchases/'.$purchase->json('data.id').'/receive', [
            'items' => [['purchase_item_id' => $purchaseItemId, 'quantity' => 2]],
        ], $headers)->assertUnprocessable();
        $this->assertSame(100.0, (float) DB::table('stock_balances')->where('product_variant_id', 1)->value('quantity_on_hand'));

        $this->postJson('/api/v1/outlets/1/attendances', [
            'employee_id' => 1,
            'attendance_date' => now()->toDateString(),
            'status' => 'late',
        ], $headers)->assertUnprocessable();
    }
}
