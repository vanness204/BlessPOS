<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PurchasingManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_tenant_can_create_warehouse_purchase_and_receive_stock(): void
    {
        $this->seed();
        $user = User::where('email', 'tenant@blesspos.test')->firstOrFail();
        $supplier = Supplier::create([
            'tenant_id' => $user->tenant_id,
            'name' => 'Supplier Pembelian',
        ]);
        $product = Product::create([
            'tenant_id' => $user->tenant_id,
            'name' => 'Produk Pembelian',
            'sku' => 'BUY-1',
            'cost_price' => 1000,
            'selling_price' => 1500,
            'stock' => 4,
            'minimum_stock' => 1,
            'is_active' => true,
        ]);
        $this->actingAs($user);

        $this->post(route('warehouses.store'), [
            'code' => 'GUD-1',
            'name' => 'Gudang Utama',
            'is_default' => 1,
        ])->assertRedirect()
            ->assertSessionHas('success', 'Gudang berhasil ditambahkan.');
        $warehouseId = DB::table('warehouses')->where('tenant_id', $user->tenant_id)->value('id');

        $purchasePage = $this->get(route('purchases.index'))->assertOk()
            ->assertSee('Gudang Utama')
            ->assertSee('Produk Pembelian');
        $this->assertSame(
            1,
            substr_count($purchasePage->getContent(), 'Gudang berhasil ditambahkan.')
        );
        $this->post(route('purchases.store'), [
            'supplier_id' => $supplier->id,
            'warehouse_id' => $warehouseId,
            'product_id' => $product->id,
            'quantity' => 3,
            'unit_cost' => 1100,
            'purchase_date' => now()->toDateString(),
        ])->assertRedirect()
            ->assertSessionHas('success', 'Pembelian berhasil dicatat.');

        $purchaseId = DB::table('purchases')
            ->where('tenant_id', $user->tenant_id)
            ->value('id');
        $this->assertDatabaseHas('purchases', [
            'id' => $purchaseId,
            'status' => 'ordered',
            'total_amount' => 3300,
        ]);
        $this->assertSame(4, (int) $product->fresh()->stock);

        $this->post(route('purchases.receive', $purchaseId))
            ->assertRedirect()
            ->assertSessionHas('success', 'Barang diterima dan stok produk diperbarui.');
        $this->assertDatabaseHas('purchases', [
            'id' => $purchaseId,
            'status' => 'received',
        ]);
        $this->assertSame(7, (int) $product->fresh()->stock);
    }

    public function test_tenant_cannot_receive_another_tenants_purchase(): void
    {
        $this->seed();
        $user = User::where('email', 'tenant@blesspos.test')->firstOrFail();
        $otherTenantId = DB::table('tenants')->insertGetId([
            'foodcourt_id' => $user->foodcourt_id,
            'name' => 'Tenant Pembelian Lain',
            'slug' => 'tenant-pembelian-lain',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $supplierId = DB::table('suppliers')->insertGetId([
            'tenant_id' => $otherTenantId,
            'name' => 'Supplier Lain',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $warehouseId = DB::table('warehouses')->insertGetId([
            'tenant_id' => $otherTenantId,
            'code' => 'GUD-LAIN',
            'name' => 'Gudang Lain',
            'is_default' => true,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $purchaseId = DB::table('purchases')->insertGetId([
            'tenant_id' => $otherTenantId,
            'supplier_id' => $supplierId,
            'warehouse_id' => $warehouseId,
            'purchase_number' => 'PO-OTHER',
            'purchase_date' => now()->toDateString(),
            'status' => 'ordered',
            'payment_status' => 'unpaid',
            'total_amount' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($user)
            ->post(route('purchases.receive', $purchaseId))
            ->assertNotFound();
        $this->assertDatabaseHas('purchases', [
            'id' => $purchaseId,
            'status' => 'ordered',
        ]);
    }
}
