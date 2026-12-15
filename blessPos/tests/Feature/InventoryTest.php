<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InventoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_inventory_lists_low_out_and_sufficient_stock_separately(): void
    {
        $this->seed();
        $user = User::where('email', 'tenant@blesspos.test')->firstOrFail();

        $this->createProduct($user, 'Produk Menipis', 2, 5);
        $this->createProduct($user, 'Produk Habis', 0, 5);
        $this->createProduct($user, 'Produk Cukup', 8, 5);
        $this->createProduct($user, 'Tanpa Batas Minimum', 0, 0);

        $this->actingAs($user)
            ->get(route('inventory.index'))
            ->assertOk()
            ->assertSee('Produk Menipis')
            ->assertSee('Produk Habis')
            ->assertSee('Produk Cukup')
            ->assertSee('Stok Menipis')
            ->assertSee('Stok Habis')
            ->assertSee('Stok Cukup');

        $this->actingAs($user)
            ->get(route('inventory.index', ['status' => 'low']))
            ->assertOk()
            ->assertSee('Produk Menipis')
            ->assertDontSee('Produk Habis')
            ->assertDontSee('Produk Cukup')
            ->assertDontSee('Tanpa Batas Minimum');

        $this->actingAs($user)
            ->get(route('inventory.index', ['status' => 'out']))
            ->assertOk()
            ->assertSee('Produk Habis')
            ->assertSee('Tanpa Batas Minimum')
            ->assertDontSee('Produk Menipis');

    }

    public function test_inventory_does_not_show_inactive_or_other_tenant_products(): void
    {
        $this->seed();
        $user = User::where('email', 'tenant@blesspos.test')->firstOrFail();
        $this->createProduct($user, 'Produk Tenant Aktif', 10, 2);

        $otherTenant = Tenant::create([
            'foodcourt_id' => $user->foodcourt_id,
            'name' => 'Tenant Lain',
            'slug' => 'tenant-lain',
            'is_active' => true,
        ]);

        Product::create([
            'tenant_id' => $otherTenant->id,
            'name' => 'Produk Tenant Lain',
            'cost_price' => 1000,
            'selling_price' => 1500,
            'stock' => 1,
            'minimum_stock' => 5,
            'is_active' => true,
        ]);

        $this->createProduct($user, 'Produk Nonaktif', 1, 5, ['is_active' => false]);

        $this->actingAs($user)
            ->get(route('inventory.index'))
            ->assertOk()
            ->assertSee('Produk Tenant Aktif')
            ->assertDontSee('Produk Tenant Lain')
            ->assertDontSee('Produk Nonaktif');
    }

    public function test_inventory_search_matches_product_name_sku_and_barcode(): void
    {
        $this->seed();
        $user = User::where('email', 'tenant@blesspos.test')->firstOrFail();
        $product = $this->createProduct($user, 'Kopi Arabika', 3, 10, [
            'sku' => 'KOPI-001',
            'barcode' => '8991234567890',
        ]);

        $this->actingAs($user)
            ->get(route('inventory.index', ['q' => 'Arabika']))
            ->assertOk()
            ->assertSee('Kopi Arabika');

        $this->actingAs($user)
            ->get(route('inventory.index', ['q' => 'KOPI-001']))
            ->assertOk()
            ->assertSee('Kopi Arabika');

        $this->actingAs($user)
            ->get(route('inventory.index', ['q' => '8991234567890']))
            ->assertOk()
            ->assertSee('Kopi Arabika');

        $this->assertDatabaseHas('products', ['id' => $product->id]);
    }

    private function createProduct(User $user, string $name, int $stock, int $minimumStock, array $attributes = []): Product
    {
        return Product::create(array_merge([
            'tenant_id' => $user->tenant_id,
            'name' => $name,
            'cost_price' => 1000,
            'selling_price' => 1500,
            'stock' => $stock,
            'minimum_stock' => $minimumStock,
            'is_active' => true,
        ], $attributes));
    }
}
