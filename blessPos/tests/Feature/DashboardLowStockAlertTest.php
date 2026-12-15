<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardLowStockAlertTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_shows_low_stock_and_out_of_stock_alerts_for_the_current_tenant(): void
    {
        $this->seed();
        $user = User::where('email', 'tenant@blesspos.test')->firstOrFail();

        $this->createProduct($user, 'Kopi Tinggal Sedikit', 1, 5);
        $this->createProduct($user, 'Gula Habis', 0, 10);
        $this->createProduct($user, 'Susu Aman', 20, 5);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Peringatan Persediaan')
            ->assertSee('Kopi Tinggal Sedikit')
            ->assertSee('1 produk menipis')
            ->assertSee('1 produk habis')
            ->assertSee(route('inventory.index', ['status' => 'low']), false);
    }

    private function createProduct(User $user, string $name, int $stock, int $minimumStock): Product
    {
        return Product::create([
            'tenant_id' => $user->tenant_id,
            'name' => $name,
            'cost_price' => 1000,
            'selling_price' => 1500,
            'stock' => $stock,
            'minimum_stock' => $minimumStock,
            'is_active' => true,
        ]);
    }
}
