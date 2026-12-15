<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductImageTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_photo_is_saved_and_shown_in_the_product_list(): void
    {
        Storage::fake('public');
        $this->seed();
        $user = User::where('email', 'tenant@blesspos.test')->firstOrFail();
        $gif = base64_decode('R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7', true);

        $this->actingAs($user)
            ->post('/products', [
                'name' => 'Produk Berfoto',
                'category_id' => 'default:makanan',
                'sku' => 'FOTO-001',
                'cost_price' => 5000,
                'selling_price' => 8000,
                'stock' => 10,
                'minimum_stock' => 1,
                'image' => UploadedFile::fake()->createWithContent('produk.gif', $gif),
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $product = Product::where('name', 'Produk Berfoto')->firstOrFail();
        $this->assertSame($user->tenant_id, $product->tenant_id);
        $this->assertSame('Makanan', $product->category->name);
        $this->assertStringStartsWith('products/', $product->image_path);
        $originalImagePath = $product->image_path;
        Storage::disk('public')->assertExists($originalImagePath);

        $this->actingAs($user)
            ->put('/products/'.$product->id.'/image', [
                'image' => UploadedFile::fake()->createWithContent('produk-baru.gif', $gif),
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $product->refresh();
        $this->assertNotSame($originalImagePath, $product->image_path);
        Storage::disk('public')->assertMissing($originalImagePath);
        Storage::disk('public')->assertExists($product->image_path);

        $this->actingAs($user)
            ->get('/products')
            ->assertOk()
            ->assertSee(asset('storage/'.$product->image_path), false);
    }
}
