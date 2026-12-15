<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ProductExpiryTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_creation_records_expiry_on_an_initial_stock_batch(): void
    {
        $this->seed();
        $user = User::where('email', 'tenant@blesspos.test')->firstOrFail();
        $expiryDate = today()->addDays(10)->toDateString();

        $this->actingAs($user)
            ->from(route('products.index'))
            ->post(route('products.store'), [
                'category_id' => 'default:makanan',
                'name' => 'Roti Kedaluwarsa',
                'cost_price' => 1000,
                'selling_price' => 1500,
                'stock' => 5,
                'minimum_stock' => 1,
                'expiry_date' => $expiryDate,
            ])
            ->assertRedirect(route('products.index'))
            ->assertSessionHas('success', 'Produk berhasil ditambahkan.');

        $product = Product::where('tenant_id', $user->tenant_id)
            ->where('name', 'Roti Kedaluwarsa')
            ->firstOrFail();
        $this->assertDatabaseHas('product_batches', [
            'tenant_id' => $user->tenant_id,
            'product_id' => $product->id,
            'purchase_id' => null,
            'purchase_item_id' => null,
            'expiry_date' => $expiryDate,
            'quantity_received' => 5,
            'quantity_available' => 5,
        ]);
        $this->get(route('products.index'))->assertOk()->assertSee('Roti Kedaluwarsa')->assertSee('Exp');
        $this->get(route('inventory.index'))->assertOk()->assertSee('Segera kedaluwarsa');
    }

    public function test_pos_sale_reduces_the_tracked_initial_stock_batch(): void
    {
        $this->seed();
        $user = User::where('email', 'tenant@blesspos.test')->firstOrFail();
        $product = Product::create([
            'tenant_id' => $user->tenant_id,
            'name' => 'Produk Batch Awal',
            'selling_price' => 1000,
            'stock' => 4,
            'is_active' => true,
        ]);
        $batchId = DB::table('product_batches')->insertGetId([
            'tenant_id' => $user->tenant_id,
            'product_id' => $product->id,
            'purchase_id' => null,
            'purchase_item_id' => null,
            'expiry_date' => today()->addDays(5)->toDateString(),
            'quantity_received' => 4,
            'quantity_available' => 4,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($user)->post(route('pos.store'), [
            'items' => [['product_id' => $product->id, 'quantity' => 2]],
            'payment_method' => 'cash',
            'paid_amount' => 2000,
        ])->assertRedirect(route('transactions.index'));

        $this->assertSame(2, (int) $product->fresh()->stock);
        $this->assertDatabaseHas('product_batches', [
            'id' => $batchId,
            'quantity_available' => 2,
        ]);
    }
}
