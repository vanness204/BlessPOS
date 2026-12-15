<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MasterDataCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_category_can_be_created_updated_and_cannot_be_deleted_while_in_use(): void
    {
        $this->seed();
        $user = User::where('email', 'tenant@blesspos.test')->firstOrFail();
        $this->actingAs($user);

        $this->post(route('categories.store'), ['name' => 'Makanan Ringan'])
            ->assertRedirect()
            ->assertSessionHas('success', 'Kategori berhasil ditambahkan.');
        $category = Category::where('tenant_id', $user->tenant_id)->where('slug', 'makanan-ringan')->firstOrFail();
        $this->post(route('categories.store'), ['name' => 'Makanan Ringan'])->assertSessionHasErrors('slug');

        $this->put(route('categories.update', $category), ['name' => 'Camilan'])
            ->assertRedirect()
            ->assertSessionHas('success', 'Kategori berhasil diperbarui.');
        $this->assertSame('camilan', $category->fresh()->slug);
        $this->get(route('master.index'))->assertOk()->assertSee('Camilan');

        $product = Product::create([
            'tenant_id' => $user->tenant_id,
            'category_id' => $category->id,
            'name' => 'Produk Camilan',
            'selling_price' => 1000,
            'stock' => 1,
        ]);
        $this->get(route('products.index'))->assertOk()->assertSee('Produk Camilan');
        $this->put(route('products.update', $product), [
            'category_id' => $category->id,
            'name' => 'Produk Camilan Baru',
            'cost_price' => 500,
            'selling_price' => 1200,
            'stock' => 1,
            'minimum_stock' => 0,
        ])->assertRedirect()->assertSessionHas('success', 'Produk berhasil diperbarui.');
        $this->assertSame('Produk Camilan Baru', $product->fresh()->name);
        $this->delete(route('categories.destroy', $category))->assertStatus(422);
        $this->assertDatabaseHas('categories', ['id' => $category->id]);
    }

    public function test_product_edit_rejects_category_from_another_tenant(): void
    {
        $this->seed();
        $user = User::where('email', 'tenant@blesspos.test')->firstOrFail();
        $otherTenantId = DB::table('tenants')->insertGetId([
            'foodcourt_id' => $user->foodcourt_id,
            'name' => 'Tenant Master Lain',
            'slug' => 'tenant-master-lain',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $otherCategory = Category::create([
            'tenant_id' => $otherTenantId,
            'name' => 'Kategori Lain',
            'slug' => 'kategori-lain',
            'is_active' => true,
        ]);
        $product = Product::create([
            'tenant_id' => $user->tenant_id,
            'name' => 'Produk Tenant',
            'selling_price' => 1000,
            'stock' => 2,
        ]);

        $this->actingAs($user)
            ->put(route('products.update', $product), [
                'category_id' => $otherCategory->id,
                'name' => 'Produk Tenant',
                'cost_price' => 500,
                'selling_price' => 1000,
                'stock' => 2,
                'minimum_stock' => 0,
            ])
            ->assertSessionHasErrors('category_id');
        $this->assertNull($product->fresh()->category_id);
    }

    public function test_supplier_can_be_edited_and_supplier_with_purchase_history_is_protected(): void
    {
        $this->seed();
        $user = User::where('email', 'tenant@blesspos.test')->firstOrFail();
        $supplier = Supplier::create([
            'tenant_id' => $user->tenant_id,
            'name' => 'Supplier Awal',
        ]);
        $this->actingAs($user)
            ->get(route('suppliers.index'))
            ->assertOk()
            ->assertSee('Supplier Awal');
        $this->actingAs($user)
            ->put(route('suppliers.update', $supplier), [
                'name' => 'Supplier Diperbarui',
                'contact_name' => 'Kontak',
                'phone' => '08123456789',
                'email' => 'supplier@example.test',
                'address' => 'Alamat',
            ])
            ->assertRedirect()
            ->assertSessionHas('success', 'Supplier berhasil diperbarui.');
        $this->assertSame('Supplier Diperbarui', $supplier->fresh()->name);

        $warehouseId = DB::table('warehouses')->insertGetId([
            'tenant_id' => $user->tenant_id,
            'code' => 'TEST-WH',
            'name' => 'Gudang Tes',
            'is_default' => true,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('purchases')->insert([
            'tenant_id' => $user->tenant_id,
            'supplier_id' => $supplier->id,
            'warehouse_id' => $warehouseId,
            'purchase_number' => 'TEST-PO-001',
            'purchase_date' => today()->toDateString(),
            'status' => 'ordered',
            'total_amount' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->delete(route('suppliers.destroy', $supplier))->assertStatus(422);
        $this->assertDatabaseHas('suppliers', ['id' => $supplier->id]);
    }
}
