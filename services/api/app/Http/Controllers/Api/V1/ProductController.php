<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProductController extends Controller
{
    public function index(Request $request, ?int $outlet = null): JsonResponse
    {
        $tenantId = $request->user()->tenant_id;
        $query = DB::table('products')
            ->leftJoin('categories', 'categories.id', '=', 'products.category_id')
            ->leftJoin('product_variants', 'product_variants.product_id', '=', 'products.id')
            ->leftJoin('outlet_product_prices', 'outlet_product_prices.product_variant_id', '=', 'product_variants.id')
            ->where('products.tenant_id', $tenantId)
            ->where('products.is_active', true)
            ->whereNull('products.deleted_at')
            ->select([
                'products.id',
                'products.name',
                'categories.name as category',
                'product_variants.id as variant_id',
                'outlet_product_prices.selling_price',
                'outlet_product_prices.cost_price',
            ]);

        if ($outlet) {
            $query->where('outlet_product_prices.outlet_id', $outlet);
        }

        $products = $query->orderBy('products.name')->get()->map(function ($product) {
            $product->selling_price = (float) ($product->selling_price ?? 0);
            $product->cost_price = (float) ($product->cost_price ?? 0);
            return $product;
        });

        return response()->json(['success' => true, 'data' => $products]);
    }
}
