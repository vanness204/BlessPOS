<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ProductController extends Controller
{
    public function index(Request $request, ?int $outlet = null): JsonResponse
    {
        $tenantId = $request->user()->tenant_id;

        if (!Schema::hasTable('product_variants')) {
            if ($outlet !== null) {
                abort_unless((int) $outlet === (int) $tenantId, 404, 'Outlet tidak ditemukan.');
            }

            $products = DB::table('products')
                ->leftJoin('categories', 'categories.id', '=', 'products.category_id')
                ->where('products.tenant_id', $tenantId)
                ->where('products.is_active', true)
                ->orderBy('products.name')
                ->get([
                    'products.id',
                    'products.name',
                    'categories.name as category',
                    'categories.id as category_id',
                    'categories.parent_id as category_parent_id',
                    'products.id as variant_id',
                    'products.name as variant_name',
                    'products.sku',
                    'products.selling_price',
                    'products.cost_price',
                    'products.stock',
                    'products.image_path',
                ])
                ->map(function ($product) {
                    $product->selling_price = (float) $product->selling_price;
                    $product->cost_price = (float) $product->cost_price;
                    $product->stock = (float) $product->stock;
                    $product->image_url = $this->imageUrl($product->image_path);

                    return $product;
                });

            return response()->json(['success' => true, 'data' => $products]);
        }

        $query = DB::table('products')
            ->leftJoin('categories', 'categories.id', '=', 'products.category_id')
            ->leftJoin('product_variants', 'product_variants.product_id', '=', 'products.id')
            ->leftJoin('outlet_product_prices', 'outlet_product_prices.product_variant_id', '=', 'product_variants.id')
            ->leftJoin('product_outlets', function ($join) {
                $join->on('product_outlets.product_id', '=', 'products.id')
                    ->on('product_outlets.outlet_id', '=', 'outlet_product_prices.outlet_id');
            })
            ->leftJoin('outlet_inventory_settings', 'outlet_inventory_settings.outlet_id', '=', 'outlet_product_prices.outlet_id')
            ->leftJoin('stock_balances', function ($join) {
                $join->on('stock_balances.product_variant_id', '=', 'product_variants.id')
                    ->on('stock_balances.warehouse_id', '=', 'outlet_inventory_settings.default_warehouse_id');
            })
            ->where('products.tenant_id', $tenantId)
            ->where('products.is_active', true)
            ->whereNull('products.deleted_at')
            ->where('product_variants.is_active', true)
            ->whereNull('product_variants.deleted_at')
            ->where('outlet_product_prices.is_active', true)
            ->where('product_outlets.is_available', true)
            ->select([
                'products.id',
                'products.name',
                'categories.name as category',
                'categories.id as category_id',
                'categories.parent_id as category_parent_id',
                'product_variants.id as variant_id',
                'product_variants.name as variant_name',
                'product_variants.sku',
                'outlet_product_prices.selling_price',
                'outlet_product_prices.cost_price',
                'products.image_path',
                DB::raw(
                    'COALESCE(stock_balances.quantity_on_hand, 0) - '.
                    'COALESCE(stock_balances.quantity_reserved, 0) as stock'
                ),
            ]);

        if ($outlet) {
            abort_unless(
                DB::table('outlets')->where('id', $outlet)->where('tenant_id', $tenantId)->exists(),
                404
            );
            $query->where('outlet_product_prices.outlet_id', $outlet);
        }

        $products = $query->orderBy('products.name')->get()->map(function ($product) {
            $product->selling_price = (float) ($product->selling_price ?? 0);
            $product->cost_price = (float) ($product->cost_price ?? 0);
            $product->stock = (float) ($product->stock ?? 0);
            $product->image_url = $this->imageUrl($product->image_path);
            return $product;
        });

        return response()->json(['success' => true, 'data' => $products]);
    }

    private function imageUrl(?string $imagePath): ?string
    {
        if (! $imagePath) {
            return null;
        }

        $websiteUrl = rtrim((string) (config('services.website_url') ?: config('app.url')), '/');

        return $websiteUrl.'/storage/'.ltrim($imagePath, '/');
    }
}
