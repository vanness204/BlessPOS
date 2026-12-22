<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DiningTablesTest extends TestCase
{
    use RefreshDatabase;

    public function test_tenant_owner_can_create_tables_and_view_the_customer_qr(): void
    {
        $this->seed();
        $owner = User::where('email', 'tenant@blesspos.test')->firstOrFail();
        config(['services.website_url' => 'https://pos.example.test']);

        $this->actingAs($owner)
            ->post(route('dining-tables.store'), [
                'floor' => 'Lantai 2',
                'table_number' => 'B-01',
                'capacity' => 6,
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $table = DB::table('dining_tables')->where('table_number', 'B-01')->first();
        $this->assertSame((int) $owner->tenant_id, (int) $table->tenant_id);
        $this->assertSame(64, strlen($table->qr_token));

        $this->actingAs($owner)
            ->get(route('dining-tables.index'))
            ->assertOk()
            ->assertSee('https://pos.example.test/order/'.$table->qr_token)
            ->assertSee('Meja & QR Pelanggan');

        $this->actingAs($owner)
            ->get(route('dining-tables.qr', $table->id))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/svg+xml')
            ->assertSee('<svg', false);
    }

    public function test_customer_qr_order_is_queued_for_cashier_without_decrementing_stock(): void
    {
        $this->seed();
        $tenantId = DB::table('users')->where('email', 'tenant@blesspos.test')->value('tenant_id');
        $productId = DB::table('products')->insertGetId([
            'tenant_id' => $tenantId,
            'name' => 'Nasi Goreng',
            'cost_price' => 10000,
            'selling_price' => 20000,
            'stock' => 10,
            'minimum_stock' => 1,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $product = DB::table('products')->where('id', $productId)->first();
        $owner = User::where('email', 'tenant@blesspos.test')->firstOrFail();
        $tableId = DB::table('dining_tables')->insertGetId([
            'tenant_id' => $tenantId,
            'floor' => 'Lantai 1',
            'table_number' => 'A-01',
            'capacity' => 4,
            'qr_token' => str_repeat('a', 64),
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $originalStock = (int) $product->stock;

        $this->get(route('customer-order.show', ['token' => str_repeat('a', 64)]))
            ->assertOk()
            ->assertSee('Nasi Goreng');

        $this->post(route('customer-order.store', ['token' => str_repeat('a', 64)]), [
            'customer_name' => 'Pelanggan QR',
            'guest_count' => 2,
            'items' => [[
                'product_id' => $product->id,
                'quantity' => 2,
                'note' => 'Tanpa pedas',
            ]],
        ])
            ->assertOk()
            ->assertSee('Pesanan terkirim')
            ->assertSee('pembayaran di kasir');

        $order = DB::table('customer_qr_orders')->where('dining_table_id', $tableId)->first();
        $this->assertSame('pending', $order->status);
        $this->assertSame((float) $product->selling_price * 2, (float) $order->total_amount);
        $this->assertSame(1, DB::table('table_sessions')->where('dining_table_id', $tableId)->where('status', 'open')->count());
        $this->assertSame($originalStock, (int) DB::table('products')->where('id', $product->id)->value('stock'));
        $this->assertSame(2, (int) DB::table('customer_qr_order_items')->where('customer_qr_order_id', $order->id)->value('quantity'));
        $this->assertDatabaseHas('customer_qr_order_items', [
            'customer_qr_order_id' => $order->id,
            'product_id' => $product->id,
            'note' => 'Tanpa pedas',
        ]);

        $sessionId = DB::table('table_sessions')->where('dining_table_id', $tableId)->value('id');
        $this->actingAs($owner)
            ->post(route('dining-tables.sessions.close', $sessionId))
            ->assertSessionHasErrors('session');

        $this->actingAs($owner)
            ->patch(route('customer-qr-orders.status', $order->id), ['status' => 'rejected'])
            ->assertSessionHasNoErrors();

        $this->actingAs($owner)
            ->post(route('dining-tables.sessions.close', $sessionId))
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('table_sessions', ['id' => $sessionId, 'status' => 'closed']);

        DB::table('customer_qr_orders')->where('id', $order->id)->update([
            'status' => 'accepted',
            'payment_status' => 'paid',
            'transaction_id' => 1,
        ]);
        $this->actingAs($owner)
            ->patch(route('customer-qr-orders.status', $order->id), ['status' => 'rejected'])
            ->assertStatus(422);
    }
}
