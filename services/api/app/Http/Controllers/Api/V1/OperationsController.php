<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Support\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OperationsController extends Controller
{
    public function categories(Request $request): JsonResponse
    {
        $query = DB::table('categories')
            ->where('tenant_id', $request->user()->tenant_id);
        if (Schema::hasColumn('categories', 'deleted_at')) {
            $query->whereNull('deleted_at');
        }
        if (Schema::hasColumn('categories', 'sort_order')) {
            $query->orderBy('sort_order');
        }
        $categories = $query->orderBy('name')->get(
            Schema::hasColumn('categories', 'description')
                ? ['id', 'name', 'description', 'is_active']
                : ['id', 'name', 'is_active']
        );

        return response()->json(['success' => true, 'data' => $categories]);
    }

    public function storeCategory(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);
        $tenantId = $request->user()->tenant_id;
        $category = [
            'tenant_id' => $tenantId,
            'name' => $validated['name'],
            'slug' => Str::slug($validated['name']).'-'.Str::lower(Str::random(5)),
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ];
        if (Schema::hasColumn('categories', 'description')) {
            $category['description'] = $validated['description'] ?? null;
        }
        $id = DB::table('categories')->insertGetId($category);

        return response()->json([
            'success' => true,
            'data' => DB::table('categories')->find($id),
        ], 201);
    }

    public function warehouses(Request $request): JsonResponse
    {
        $validated = $request->validate(['outlet_id' => ['nullable', 'integer']]);
        $tenantId = $request->user()->tenant_id;
        $query = DB::table('warehouses')
            ->where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->whereNull('deleted_at');
        if (!empty($validated['outlet_id'])) {
            abort_unless(
                DB::table('outlets')->where('id', $validated['outlet_id'])->where('tenant_id', $tenantId)->exists(),
                404,
                'Outlet tidak ditemukan.'
            );
            $query->where(function ($builder) use ($validated) {
                $builder->whereNull('outlet_id')->orWhere('outlet_id', $validated['outlet_id']);
            });
        }

        return response()->json([
            'success' => true,
            'data' => $query->orderByDesc('is_default')->orderBy('name')->get(['id', 'code', 'name', 'outlet_id']),
        ]);
    }

    public function storeProduct(Request $request): JsonResponse
    {
        if (!Schema::hasTable('product_variants')) {
            return $this->storeWebsiteProduct($request);
        }

        $validated = $request->validate([
            'outlet_id' => ['required', 'integer', 'exists:outlets,id'],
            'category_id' => ['nullable', 'integer'],
            'name' => ['required', 'string', 'max:180'],
            'variant_name' => ['required', 'string', 'max:150'],
            'sku' => ['nullable', 'string', 'max:100'],
            'barcode' => ['nullable', 'string', 'max:100'],
            'selling_price' => ['required', 'numeric', 'min:0'],
            'cost_price' => ['nullable', 'numeric', 'min:0'],
            'opening_stock' => ['nullable', 'numeric', 'min:0'],
        ]);
        $tenantId = $request->user()->tenant_id;
        abort_unless(
            DB::table('outlets')->where('id', $validated['outlet_id'])->where('tenant_id', $tenantId)->exists(),
            404,
            'Outlet tidak ditemukan.'
        );
        if (!empty($validated['category_id'])) {
            abort_unless(
                DB::table('categories')
                    ->where('id', $validated['category_id'])
                    ->where('tenant_id', $tenantId)
                    ->whereNull('deleted_at')
                    ->exists(),
                404,
                'Kategori tidak ditemukan.'
            );
        }
        if (!empty($validated['sku']) && DB::table('product_variants')
            ->where('tenant_id', $tenantId)->where('sku', $validated['sku'])->exists()) {
            throw ValidationException::withMessages(['sku' => 'SKU sudah digunakan tenant ini.']);
        }
        if ((float) ($validated['opening_stock'] ?? 0) > 0 &&
            !DB::table('outlet_inventory_settings')
                ->where('tenant_id', $tenantId)
                ->where('outlet_id', $validated['outlet_id'])
                ->whereNotNull('default_warehouse_id')
                ->exists()) {
            throw ValidationException::withMessages([
                'opening_stock' => 'Gudang default outlet belum disetel untuk mencatat stok awal.',
            ]);
        }

        $product = DB::transaction(function () use ($validated, $tenantId, $request) {
            $productId = DB::table('products')->insertGetId([
                'tenant_id' => $tenantId,
                'category_id' => $validated['category_id'] ?? null,
                'code' => 'PRD-'.Str::upper(Str::random(8)),
                'name' => $validated['name'],
                'product_type' => 'goods',
                'track_stock' => true,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $variantId = DB::table('product_variants')->insertGetId([
                'tenant_id' => $tenantId,
                'product_id' => $productId,
                'name' => $validated['variant_name'],
                'sku' => $validated['sku'] ?? null,
                'barcode' => $validated['barcode'] ?? null,
                'is_default' => true,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            DB::table('product_outlets')->insert([
                'tenant_id' => $tenantId,
                'outlet_id' => $validated['outlet_id'],
                'product_id' => $productId,
                'outlet_sku' => $validated['sku'] ?? null,
                'is_available' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            DB::table('outlet_product_prices')->insert([
                'tenant_id' => $tenantId,
                'outlet_id' => $validated['outlet_id'],
                'product_variant_id' => $variantId,
                'selling_price' => $validated['selling_price'],
                'cost_price' => $validated['cost_price'] ?? 0,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $openingStock = (float) ($validated['opening_stock'] ?? 0);
            $inventory = DB::table('outlet_inventory_settings')
                ->where('tenant_id', $tenantId)
                ->where('outlet_id', $validated['outlet_id'])
                ->first();
            if ($openingStock > 0 && $inventory?->default_warehouse_id) {
                DB::table('stock_balances')->insert([
                    'tenant_id' => $tenantId,
                    'warehouse_id' => $inventory->default_warehouse_id,
                    'product_variant_id' => $variantId,
                    'quantity_on_hand' => $openingStock,
                    'quantity_reserved' => 0,
                    'average_cost' => $validated['cost_price'] ?? 0,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                DB::table('stock_movements')->insert([
                    'tenant_id' => $tenantId,
                    'warehouse_id' => $inventory->default_warehouse_id,
                    'product_variant_id' => $variantId,
                    'movement_type' => 'opening',
                    'quantity_change' => $openingStock,
                    'quantity_before' => 0,
                    'quantity_after' => $openingStock,
                    'unit_cost' => $validated['cost_price'] ?? 0,
                    'reference_number' => 'OPEN-'.$productId,
                    'notes' => 'Stok awal saat produk dibuat.',
                    'created_by' => $request->user()->id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            return DB::table('products')
                ->join('product_variants', 'product_variants.product_id', '=', 'products.id')
                ->where('products.id', $productId)
                ->first([
                    'products.id',
                    'products.name',
                    'product_variants.id as variant_id',
                    'product_variants.name as variant_name',
                    'product_variants.sku',
                ]);
        });

        return response()->json(['success' => true, 'data' => $product], 201);
    }

    private function storeWebsiteProduct(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'outlet_id' => ['required', 'integer'],
            'category_id' => ['nullable', 'integer'],
            'name' => ['required', 'string', 'max:180'],
            'variant_name' => ['nullable', 'string', 'max:150'],
            'sku' => ['nullable', 'string', 'max:100'],
            'barcode' => ['nullable', 'string', 'max:100'],
            'selling_price' => ['required', 'numeric', 'min:0'],
            'cost_price' => ['nullable', 'numeric', 'min:0'],
            'opening_stock' => ['nullable', 'numeric', 'min:0'],
        ]);
        $tenantId = (int) $request->user()->tenant_id;
        abort_unless(
            (int) $validated['outlet_id'] === $tenantId,
            404,
            'Outlet tidak ditemukan.'
        );

        if (!empty($validated['category_id'])) {
            abort_unless(
                DB::table('categories')
                    ->where('id', $validated['category_id'])
                    ->where('tenant_id', $tenantId)
                    ->exists(),
                404,
                'Kategori tidak ditemukan.'
            );
        }
        if (
            !empty($validated['sku']) &&
            Schema::hasColumn('products', 'sku') &&
            DB::table('products')
                ->where('tenant_id', $tenantId)
                ->where('sku', $validated['sku'])
                ->exists()
        ) {
            throw ValidationException::withMessages([
                'sku' => 'SKU sudah digunakan tenant ini.',
            ]);
        }

        $product = [
            'tenant_id' => $tenantId,
            'name' => $validated['name'],
            'selling_price' => $validated['selling_price'],
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ];
        foreach ([
            'category_id' => $validated['category_id'] ?? null,
            'sku' => $validated['sku'] ?? null,
            'barcode' => $validated['barcode'] ?? null,
            'cost_price' => $validated['cost_price'] ?? 0,
            'stock' => (int) ($validated['opening_stock'] ?? 0),
        ] as $column => $value) {
            if (Schema::hasColumn('products', $column)) {
                $product[$column] = $value;
            }
        }
        if (Schema::hasColumn('products', 'minimum_stock')) {
            $product['minimum_stock'] = 0;
        }
        $id = DB::table('products')->insertGetId($product);

        return response()->json([
            'success' => true,
            'data' => DB::table('products')
                ->where('id', $id)
                ->first([
                    'id', 'name', 'sku', 'selling_price', 'stock',
                ]),
        ], 201);
    }

    public function suppliers(Request $request): JsonResponse
    {
        $suppliers = DB::table('suppliers')
            ->where('tenant_id', $request->user()->tenant_id)
            ->whereNull('deleted_at')
            ->orderBy('name')
            ->get(['id', 'code', 'name', 'contact_person', 'phone', 'email', 'address', 'is_active']);

        return response()->json(['success' => true, 'data' => $suppliers]);
    }

    public function storeSupplier(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'contact_person' => ['nullable', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'address' => ['nullable', 'string', 'max:2000'],
        ]);
        $id = DB::table('suppliers')->insertGetId([
            'tenant_id' => $request->user()->tenant_id,
            'name' => $validated['name'],
            'contact_person' => $validated['contact_person'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'email' => $validated['email'] ?? null,
            'address' => $validated['address'] ?? null,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json(['success' => true, 'data' => DB::table('suppliers')->find($id)], 201);
    }

    public function customers(Request $request): JsonResponse
    {
        $customers = DB::table('customers')
            ->where('tenant_id', $request->user()->tenant_id)
            ->whereNull('deleted_at')
            ->orderBy('name')
            ->get(['id', 'code', 'name', 'phone', 'email', 'address', 'opening_balance', 'is_active']);

        return response()->json(['success' => true, 'data' => $customers]);
    }

    public function storeCustomer(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:180'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:2000'],
        ]);
        $id = DB::table('customers')->insertGetId([
            'tenant_id' => $request->user()->tenant_id,
            'code' => 'CUS-'.Str::upper(Str::random(8)),
            'name' => $validated['name'],
            'phone' => $validated['phone'] ?? null,
            'email' => $validated['email'] ?? null,
            'address' => $validated['address'] ?? null,
            'opening_balance' => 0,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json(['success' => true, 'data' => DB::table('customers')->find($id)], 201);
    }

    public function reservations(Request $request, int $outlet): JsonResponse
    {
        $tenantId = $request->user()->tenant_id;
        abort_unless(
            DB::table('outlets')->where('id', $outlet)->where('tenant_id', $tenantId)->exists(),
            404,
            'Outlet tidak ditemukan.'
        );

        $reservations = DB::table('reservations')
            ->where('tenant_id', $tenantId)
            ->where('outlet_id', $outlet)
            ->orderByDesc('reservation_at')
            ->limit(100)
            ->get([
                'id', 'customer_name', 'customer_phone', 'reservation_at',
                'guest_count', 'status', 'notes',
            ]);

        return response()->json(['success' => true, 'data' => $reservations]);
    }

    public function storeReservation(Request $request, int $outlet): JsonResponse
    {
        $validated = $request->validate([
            'customer_name' => ['required', 'string', 'max:180'],
            'customer_phone' => ['nullable', 'string', 'max:30'],
            'reservation_at' => ['required', 'date'],
            'guest_count' => ['required', 'integer', 'min:1', 'max:500'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
        $tenantId = $request->user()->tenant_id;
        abort_unless(
            DB::table('outlets')->where('id', $outlet)->where('tenant_id', $tenantId)->exists(),
            404,
            'Outlet tidak ditemukan.'
        );

        $id = DB::table('reservations')->insertGetId([
            'tenant_id' => $tenantId,
            'outlet_id' => $outlet,
            'customer_name' => $validated['customer_name'],
            'customer_phone' => $validated['customer_phone'] ?? null,
            'reservation_at' => $validated['reservation_at'],
            'guest_count' => $validated['guest_count'],
            'status' => 'pending',
            'notes' => $validated['notes'] ?? null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'data' => DB::table('reservations')->find($id),
        ], 201);
    }

    public function loyaltyPrograms(Request $request): JsonResponse
    {
        $programs = DB::table('loyalty_programs')
            ->where('tenant_id', $request->user()->tenant_id)
            ->orderBy('name')
            ->get([
                'id', 'name', 'spend_amount', 'points_earned',
                'reward_points', 'reward_amount', 'is_active',
            ]);

        return response()->json(['success' => true, 'data' => $programs]);
    }

    public function storeLoyaltyProgram(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'spend_amount' => ['required', 'integer', 'min:1'],
            'points_earned' => ['required', 'integer', 'min:1'],
            'reward_points' => ['required', 'integer', 'min:1'],
            'reward_amount' => ['required', 'integer', 'min:1'],
        ]);
        $id = DB::table('loyalty_programs')->insertGetId([
            'tenant_id' => $request->user()->tenant_id,
            'name' => $validated['name'],
            'spend_amount' => $validated['spend_amount'],
            'points_earned' => $validated['points_earned'],
            'reward_points' => $validated['reward_points'],
            'reward_amount' => $validated['reward_amount'],
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'data' => DB::table('loyalty_programs')->find($id),
        ], 201);
    }

    public function giftCards(Request $request, int $outlet): JsonResponse
    {
        $tenantId = $request->user()->tenant_id;
        abort_unless(
            DB::table('outlets')->where('id', $outlet)->where('tenant_id', $tenantId)->exists(),
            404,
            'Outlet tidak ditemukan.'
        );

        $giftCards = DB::table('gift_cards')
            ->where('tenant_id', $tenantId)
            ->where('outlet_id', $outlet)
            ->orderByDesc('created_at')
            ->limit(100)
            ->get([
                'id', 'code', 'recipient_name', 'initial_balance',
                'balance', 'expires_at', 'status',
            ]);

        return response()->json(['success' => true, 'data' => $giftCards]);
    }

    public function storeGiftCard(Request $request, int $outlet): JsonResponse
    {
        $validated = $request->validate([
            'recipient_name' => ['nullable', 'string', 'max:180'],
            'initial_balance' => ['required', 'integer', 'min:1'],
            'expires_at' => ['nullable', 'date', 'after_or_equal:today'],
        ]);
        $tenantId = $request->user()->tenant_id;
        abort_unless(
            DB::table('outlets')->where('id', $outlet)->where('tenant_id', $tenantId)->exists(),
            404,
            'Outlet tidak ditemukan.'
        );

        do {
            $code = 'GC-' . Str::upper(Str::random(10));
        } while (DB::table('gift_cards')->where('tenant_id', $tenantId)->where('code', $code)->exists());

        $id = DB::table('gift_cards')->insertGetId([
            'tenant_id' => $tenantId,
            'outlet_id' => $outlet,
            'code' => $code,
            'recipient_name' => $validated['recipient_name'] ?? null,
            'initial_balance' => $validated['initial_balance'],
            'balance' => $validated['initial_balance'],
            'expires_at' => $validated['expires_at'] ?? null,
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'data' => DB::table('gift_cards')->find($id),
        ], 201);
    }

    public function inventory(Request $request, int $outlet): JsonResponse
    {
        $tenantId = $request->user()->tenant_id;
        $outletRow = DB::table('outlets')
            ->where('id', $outlet)
            ->where('tenant_id', $tenantId)
            ->first();
        abort_unless($outletRow, 404, 'Outlet tidak ditemukan.');

        $settings = DB::table('outlet_inventory_settings')
            ->where('tenant_id', $tenantId)
            ->where('outlet_id', $outlet)
            ->first();
        $warehouseId = $settings?->default_warehouse_id;

        $items = $warehouseId
            ? DB::table('stock_balances')
                ->join('product_variants', 'product_variants.id', '=', 'stock_balances.product_variant_id')
                ->join('products', 'products.id', '=', 'product_variants.product_id')
                ->where('stock_balances.tenant_id', $tenantId)
                ->where('stock_balances.warehouse_id', $warehouseId)
                ->where('products.tenant_id', $tenantId)
                ->whereNull('products.deleted_at')
                ->orderBy('products.name')
                ->get([
                    'products.id as product_id',
                    'products.name as product_name',
                    'product_variants.id as variant_id',
                    'product_variants.name as variant_name',
                    'product_variants.sku',
                    'stock_balances.quantity_on_hand',
                    'stock_balances.quantity_reserved',
                    'stock_balances.average_cost',
                ])
            : collect();

        $movements = $warehouseId
            ? DB::table('stock_movements')
                ->join('product_variants', 'product_variants.id', '=', 'stock_movements.product_variant_id')
                ->join('products', 'products.id', '=', 'product_variants.product_id')
                ->where('stock_movements.tenant_id', $tenantId)
                ->where('stock_movements.warehouse_id', $warehouseId)
                ->orderByDesc('stock_movements.created_at')
                ->limit(20)
                ->get([
                    'stock_movements.id',
                    'products.name as product_name',
                    'product_variants.name as variant_name',
                    'stock_movements.movement_type',
                    'stock_movements.quantity_change',
                    'stock_movements.reference_number',
                    'stock_movements.created_at',
                ])
            : collect();

        return response()->json([
            'success' => true,
            'data' => [
                'warehouse_id' => $warehouseId,
                'tracking_enabled' => (bool) ($settings?->stock_tracking_enabled ?? false),
                'items' => $items,
                'movements' => $movements,
            ],
        ]);
    }

    public function adjustInventory(Request $request, int $outlet): JsonResponse
    {
        $validated = $request->validate([
            'variant_id' => ['required', 'integer', 'exists:product_variants,id'],
            'counted_quantity' => ['required', 'numeric', 'min:0'],
            'reason' => ['required', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
        $tenantId = $request->user()->tenant_id;
        $settings = DB::table('outlet_inventory_settings')
            ->join('outlets', 'outlets.id', '=', 'outlet_inventory_settings.outlet_id')
            ->where('outlet_inventory_settings.tenant_id', $tenantId)
            ->where('outlet_inventory_settings.outlet_id', $outlet)
            ->where('outlets.tenant_id', $tenantId)
            ->first(['outlet_inventory_settings.*']);
        abort_unless($settings?->default_warehouse_id, 422, 'Gudang default outlet belum disetel.');

        $variant = DB::table('product_variants')
            ->join('products', 'products.id', '=', 'product_variants.product_id')
            ->where('product_variants.id', $validated['variant_id'])
            ->where('product_variants.tenant_id', $tenantId)
            ->where('products.tenant_id', $tenantId)
            ->whereNull('products.deleted_at')
            ->first(['product_variants.id', 'products.name']);
        abort_unless($variant, 404, 'Varian produk tidak ditemukan.');

        $adjustment = DB::transaction(function () use ($validated, $tenantId, $settings, $variant, $request) {
            $balance = DB::table('stock_balances')
                ->where('tenant_id', $tenantId)
                ->where('warehouse_id', $settings->default_warehouse_id)
                ->where('product_variant_id', $variant->id)
                ->lockForUpdate()
                ->first();
            $before = (float) ($balance->quantity_on_hand ?? 0);
            $reserved = (float) ($balance->quantity_reserved ?? 0);
            $counted = (float) $validated['counted_quantity'];
            if ($counted < $reserved) {
                throw ValidationException::withMessages([
                    'counted_quantity' => 'Stok hasil hitung tidak boleh di bawah stok yang sudah dipesan.',
                ]);
            }

            $difference = $counted - $before;
            $number = 'ADJ-'.now()->format('YmdHis').'-'.Str::upper(Str::random(4));
            $adjustmentId = DB::table('stock_adjustments')->insertGetId([
                'tenant_id' => $tenantId,
                'warehouse_id' => $settings->default_warehouse_id,
                'adjustment_number' => $number,
                'adjustment_type' => $difference >= 0 ? 'increase' : 'decrease',
                'status' => 'posted',
                'reason' => $validated['reason'],
                'notes' => $validated['notes'] ?? null,
                'created_by' => $request->user()->id,
                'approved_by' => $request->user()->id,
                'approved_at' => now(),
                'posted_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $itemId = DB::table('stock_adjustment_items')->insertGetId([
                'stock_adjustment_id' => $adjustmentId,
                'product_variant_id' => $variant->id,
                'system_quantity' => $before,
                'counted_quantity' => $counted,
                'difference_quantity' => $difference,
                'unit_cost' => $balance->average_cost ?? 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            DB::table('stock_balances')->updateOrInsert(
                [
                    'warehouse_id' => $settings->default_warehouse_id,
                    'product_variant_id' => $variant->id,
                ],
                [
                    'tenant_id' => $tenantId,
                    'quantity_on_hand' => $counted,
                    'quantity_reserved' => $reserved,
                    'average_cost' => $balance->average_cost ?? 0,
                    'updated_at' => now(),
                    'created_at' => $balance->created_at ?? now(),
                ]
            );
            DB::table('stock_movements')->insert([
                'tenant_id' => $tenantId,
                'warehouse_id' => $settings->default_warehouse_id,
                'product_variant_id' => $variant->id,
                'stock_adjustment_item_id' => $itemId,
                'movement_type' => 'adjustment',
                'quantity_change' => $difference,
                'quantity_before' => $before,
                'quantity_after' => $counted,
                'unit_cost' => $balance->average_cost ?? 0,
                'reference_number' => $number,
                'notes' => $validated['notes'] ?? $validated['reason'],
                'created_by' => $request->user()->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return ['id' => $adjustmentId, 'number' => $number, 'quantity_change' => $difference];
        });

        return response()->json(['success' => true, 'data' => $adjustment], 201);
    }

    public function attendances(Request $request, int $outlet): JsonResponse
    {
        $validated = $request->validate(['date' => ['nullable', 'date']]);
        $tenantId = $request->user()->tenant_id;
        if (!Schema::hasColumn('attendances', 'outlet_id')) {
            abort_unless(
                $outlet === (int) $tenantId,
                404,
                'Outlet tidak ditemukan.'
            );
            $date = $validated['date'] ?? now()->toDateString();
            $rows = DB::table('attendances')
                ->join('employees', 'employees.id', '=', 'attendances.employee_id')
                ->where('attendances.tenant_id', $tenantId)
                ->where('attendances.attendance_date', $date)
                ->orderBy('employees.name')
                ->get([
                    'attendances.id',
                    'attendances.employee_id',
                    'employees.name as employee_name',
                    'attendances.attendance_date',
                    'attendances.clock_in as check_in_at',
                    'attendances.clock_out as check_out_at',
                    'attendances.status',
                ]);

            return response()->json(['success' => true, 'data' => $rows]);
        }
        abort_unless(
            DB::table('outlets')->where('id', $outlet)->where('tenant_id', $tenantId)->exists(),
            404,
            'Outlet tidak ditemukan.'
        );
        $date = $validated['date'] ?? now()->toDateString();
        $rows = DB::table('attendances')
            ->join('employees', 'employees.id', '=', 'attendances.employee_id')
            ->where('attendances.tenant_id', $tenantId)
            ->where('attendances.outlet_id', $outlet)
            ->where('attendances.attendance_date', $date)
            ->orderBy('employees.name')
            ->get([
                'attendances.id',
                'attendances.employee_id',
                'employees.name as employee_name',
                'attendances.attendance_date',
                'attendances.check_in_at',
                'attendances.check_out_at',
                'attendances.work_duration_minutes',
                'attendances.status',
                'attendances.notes',
            ]);

        return response()->json(['success' => true, 'data' => $rows]);
    }

    public function storeAttendance(Request $request, int $outlet): JsonResponse
    {
        $validated = $request->validate([
            'employee_id' => ['required', 'integer', 'exists:employees,id'],
            'attendance_date' => ['nullable', 'date'],
            'check_in_at' => ['nullable', 'date'],
            'check_out_at' => ['nullable', 'date', 'after_or_equal:check_in_at'],
            'status' => ['required', 'in:present,late,leave,absent'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
        $tenantId = $request->user()->tenant_id;
        if (!Schema::hasColumn('attendances', 'outlet_id')) {
            abort_unless(
                $outlet === (int) $tenantId,
                404,
                'Outlet tidak ditemukan.'
            );
            $employee = DB::table('employees')
                ->where('id', $validated['employee_id'])
                ->where('tenant_id', $tenantId)
                ->where('is_active', true)
                ->first();
            abort_unless($employee, 404, 'Karyawan tidak ditemukan.');
            $date = $validated['attendance_date'] ?? now()->toDateString();
            $key = [
                'tenant_id' => $tenantId,
                'employee_id' => $employee->id,
                'attendance_date' => $date,
            ];
            $existing = DB::table('attendances')->where($key)->first();
            $fields = [
                'clock_in' => isset($validated['check_in_at'])
                    ? Carbon::parse($validated['check_in_at'])->format('Y-m-d H:i:s')
                    : $existing?->clock_in,
                'clock_out' => isset($validated['check_out_at'])
                    ? Carbon::parse($validated['check_out_at'])->format('Y-m-d H:i:s')
                    : $existing?->clock_out,
                'status' => $validated['status'],
                'updated_at' => now(),
            ];
            if (!$existing) {
                $fields['created_at'] = now();
            }
            DB::table('attendances')->updateOrInsert($key, $fields);
            $attendance = DB::table('attendances')
                ->where($key)
                ->first();

            return response()->json([
                'success' => true,
                'data' => [
                    'id' => $attendance->id,
                    'employee_id' => $attendance->employee_id,
                    'attendance_date' => $attendance->attendance_date,
                    'check_in_at' => $attendance->clock_in,
                    'check_out_at' => $attendance->clock_out,
                    'status' => $attendance->status,
                ],
            ], $existing ? 200 : 201);
        }
        $employee = DB::table('employees')
            ->where('id', $validated['employee_id'])
            ->where('tenant_id', $tenantId)
            ->where('outlet_id', $outlet)
            ->where('status', 'active')
            ->first();
        abort_unless($employee, 404, 'Karyawan tidak ditemukan di outlet ini.');

        $date = $validated['attendance_date'] ?? now()->toDateString();
        $checkIn = $validated['check_in_at'] ?? null;
        $checkOut = $validated['check_out_at'] ?? null;
        $duration = $checkIn && $checkOut
            ? max(0, Carbon::parse($checkIn)->diffInMinutes(Carbon::parse($checkOut), false))
            : 0;
        $attendanceKey = [
            'tenant_id' => $tenantId,
            'employee_id' => $employee->id,
            'attendance_date' => $date,
        ];
        $attendanceFields = [
            'outlet_id' => $outlet,
            'check_in_at' => $checkIn,
            'check_out_at' => $checkOut,
            'work_duration_minutes' => $duration,
            'status' => $validated['status'],
            'notes' => $validated['notes'] ?? null,
            'updated_at' => now(),
        ];
        if (!DB::table('attendances')->where($attendanceKey)->exists()) {
            $attendanceFields['created_at'] = now();
        }
        DB::table('attendances')->updateOrInsert($attendanceKey, $attendanceFields);
        $attendance = DB::table('attendances')
            ->where('tenant_id', $tenantId)
            ->where('employee_id', $employee->id)
            ->where('attendance_date', $date)
            ->first();

        return response()->json(['success' => true, 'data' => $attendance]);
    }

    public function purchases(Request $request): JsonResponse
    {
        $purchases = DB::table('purchases')
            ->join('suppliers', 'suppliers.id', '=', 'purchases.supplier_id')
            ->where('purchases.tenant_id', $request->user()->tenant_id)
            ->orderByDesc('purchases.purchase_date')
            ->limit(100)
            ->get([
                'purchases.id',
                'purchases.purchase_number',
                'purchases.purchase_date',
                'purchases.status',
                'purchases.payment_status',
                'purchases.total_amount',
                'suppliers.name as supplier_name',
            ]);

        return response()->json(['success' => true, 'data' => $purchases]);
    }

    public function showPurchase(Request $request, int $purchase): JsonResponse
    {
        $purchaseRow = DB::table('purchases')
            ->join('suppliers', 'suppliers.id', '=', 'purchases.supplier_id')
            ->where('purchases.id', $purchase)
            ->where('purchases.tenant_id', $request->user()->tenant_id)
            ->first([
                'purchases.id',
                'purchases.purchase_number',
                'purchases.purchase_date',
                'purchases.status',
                'purchases.payment_status',
                'purchases.total_amount',
                'suppliers.name as supplier_name',
            ]);
        abort_unless($purchaseRow, 404, 'Pembelian tidak ditemukan.');
        $items = DB::table('purchase_items')
            ->join('product_variants', 'product_variants.id', '=', 'purchase_items.product_variant_id')
            ->join('products', 'products.id', '=', 'product_variants.product_id')
            ->where('purchase_items.purchase_id', $purchase)
            ->where('product_variants.tenant_id', $request->user()->tenant_id)
            ->get([
                'purchase_items.id',
                'purchase_items.product_variant_id as variant_id',
                'products.name as product_name',
                'product_variants.name as variant_name',
                'purchase_items.quantity_ordered',
                'purchase_items.quantity_received',
                'purchase_items.unit_cost',
                'purchase_items.subtotal',
            ]);

        return response()->json([
            'success' => true,
            'data' => ['purchase' => $purchaseRow, 'items' => $items],
        ]);
    }

    public function storePurchase(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'supplier_id' => ['required', 'integer', 'exists:suppliers,id'],
            'warehouse_id' => ['required', 'integer', 'exists:warehouses,id'],
            'outlet_id' => ['nullable', 'integer', 'exists:outlets,id'],
            'purchase_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.variant_id' => ['required', 'integer', 'exists:product_variants,id'],
            'items.*.quantity' => ['required', 'numeric', 'min:0.0001'],
            'items.*.unit_cost' => ['required', 'numeric', 'min:0'],
        ]);
        $tenantId = $request->user()->tenant_id;
        $variantIds = array_column($validated['items'], 'variant_id');
        if (count($variantIds) !== count(array_unique($variantIds))) {
            throw ValidationException::withMessages([
                'items' => 'Setiap varian produk hanya boleh dicantumkan satu kali dalam pembelian.',
            ]);
        }
        $supplierExists = DB::table('suppliers')
            ->where('id', $validated['supplier_id'])
            ->where('tenant_id', $tenantId)
            ->whereNull('deleted_at')
            ->exists();
        $warehouseExists = DB::table('warehouses')
            ->where('id', $validated['warehouse_id'])
            ->where('tenant_id', $tenantId)
            ->whereNull('deleted_at')
            ->exists();
        abort_unless($supplierExists && $warehouseExists, 404, 'Supplier atau gudang tidak ditemukan.');
        if (!empty($validated['outlet_id'])) {
            abort_unless(
                DB::table('outlets')->where('id', $validated['outlet_id'])->where('tenant_id', $tenantId)->exists(),
                404,
                'Outlet tidak ditemukan.'
            );
        }

        $purchase = DB::transaction(function () use ($validated, $tenantId, $request) {
            $subtotal = 0;
            $items = [];
            foreach ($validated['items'] as $item) {
                $variant = DB::table('product_variants')
                    ->join('products', 'products.id', '=', 'product_variants.product_id')
                    ->where('product_variants.id', $item['variant_id'])
                    ->where('product_variants.tenant_id', $tenantId)
                    ->where('products.tenant_id', $tenantId)
                    ->whereNull('products.deleted_at')
                    ->first(['product_variants.id', 'products.name']);
                if (!$variant) {
                    throw ValidationException::withMessages(['items' => 'Varian produk tidak termasuk tenant ini.']);
                }
                $lineTotal = (float) $item['quantity'] * (float) $item['unit_cost'];
                $subtotal += $lineTotal;
                $items[] = [$item, $lineTotal];
            }

            $purchaseNumber = 'PO-'.now()->format('YmdHis').'-'.Str::upper(Str::random(4));
            $purchaseId = DB::table('purchases')->insertGetId([
                'tenant_id' => $tenantId,
                'supplier_id' => $validated['supplier_id'],
                'outlet_id' => $validated['outlet_id'] ?? null,
                'warehouse_id' => $validated['warehouse_id'],
                'purchase_number' => $purchaseNumber,
                'purchase_date' => $validated['purchase_date'],
                'status' => 'ordered',
                'payment_status' => 'unpaid',
                'payment_term' => 'cash',
                'subtotal' => $subtotal,
                'total_amount' => $subtotal,
                'notes' => $validated['notes'] ?? null,
                'created_by' => $request->user()->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            foreach ($items as [$item, $lineTotal]) {
                DB::table('purchase_items')->insert([
                    'purchase_id' => $purchaseId,
                    'product_variant_id' => $item['variant_id'],
                    'quantity_ordered' => $item['quantity'],
                    'quantity_received' => 0,
                    'unit_cost' => $item['unit_cost'],
                    'subtotal' => $lineTotal,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            return DB::table('purchases')->where('id', $purchaseId)->first();
        });

        return response()->json(['success' => true, 'data' => $purchase], 201);
    }

    public function receivePurchase(Request $request, int $purchase): JsonResponse
    {
        $validated = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.purchase_item_id' => ['required', 'integer', 'exists:purchase_items,id'],
            'items.*.quantity' => ['required', 'numeric', 'min:0.0001'],
        ]);
        $tenantId = $request->user()->tenant_id;

        $receipt = DB::transaction(function () use ($validated, $tenantId, $purchase, $request) {
            $purchaseRow = DB::table('purchases')
                ->where('id', $purchase)
                ->where('tenant_id', $tenantId)
                ->lockForUpdate()
                ->first();
            abort_unless($purchaseRow, 404, 'Pembelian tidak ditemukan.');
            abort_if(in_array($purchaseRow->status, ['received', 'cancelled'], true), 422, 'Pembelian tidak dapat diterima lagi.');

            $receiptNumber = 'GRN-'.now()->format('YmdHis').'-'.Str::upper(Str::random(4));
            $receiptId = DB::table('purchase_receipts')->insertGetId([
                'tenant_id' => $tenantId,
                'purchase_id' => $purchase,
                'warehouse_id' => $purchaseRow->warehouse_id,
                'receipt_number' => $receiptNumber,
                'status' => 'posted',
                'received_at' => now(),
                'received_by' => $request->user()->id,
                'posted_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            foreach ($validated['items'] as $item) {
                $purchaseItem = DB::table('purchase_items')
                    ->join('product_variants', 'product_variants.id', '=', 'purchase_items.product_variant_id')
                    ->where('purchase_items.id', $item['purchase_item_id'])
                    ->where('purchase_items.purchase_id', $purchase)
                    ->where('product_variants.tenant_id', $tenantId)
                    ->lockForUpdate()
                    ->first([
                        'purchase_items.id',
                        'purchase_items.product_variant_id',
                        'purchase_items.quantity_ordered',
                        'purchase_items.quantity_received',
                        'purchase_items.unit_cost',
                    ]);
                abort_unless($purchaseItem, 404, 'Item pembelian tidak ditemukan.');
                $quantity = (float) $item['quantity'];
                abort_if(
                    (float) $purchaseItem->quantity_received + $quantity > (float) $purchaseItem->quantity_ordered,
                    422,
                    'Jumlah penerimaan melebihi jumlah pesanan.'
                );
                $balance = DB::table('stock_balances')
                    ->where('tenant_id', $tenantId)
                    ->where('warehouse_id', $purchaseRow->warehouse_id)
                    ->where('product_variant_id', $purchaseItem->product_variant_id)
                    ->lockForUpdate()
                    ->first();
                $before = (float) ($balance->quantity_on_hand ?? 0);
                $after = $before + $quantity;
                $averageCost = $after > 0
                    ? (($before * (float) ($balance->average_cost ?? 0)) +
                        ($quantity * (float) $purchaseItem->unit_cost)) / $after
                    : (float) $purchaseItem->unit_cost;

                $receiptItemId = DB::table('purchase_receipt_items')->insertGetId([
                    'purchase_receipt_id' => $receiptId,
                    'purchase_item_id' => $purchaseItem->id,
                    'product_variant_id' => $purchaseItem->product_variant_id,
                    'quantity_received' => $quantity,
                    'unit_cost' => $purchaseItem->unit_cost,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                DB::table('purchase_items')->where('id', $purchaseItem->id)->update([
                    'quantity_received' => (float) $purchaseItem->quantity_received + $quantity,
                    'updated_at' => now(),
                ]);
                DB::table('stock_balances')->updateOrInsert(
                    ['warehouse_id' => $purchaseRow->warehouse_id, 'product_variant_id' => $purchaseItem->product_variant_id],
                    [
                        'tenant_id' => $tenantId,
                        'quantity_on_hand' => $after,
                        'quantity_reserved' => $balance->quantity_reserved ?? 0,
                        'average_cost' => $averageCost,
                        'created_at' => $balance->created_at ?? now(),
                        'updated_at' => now(),
                    ]
                );
                DB::table('stock_movements')->insert([
                    'tenant_id' => $tenantId,
                    'warehouse_id' => $purchaseRow->warehouse_id,
                    'product_variant_id' => $purchaseItem->product_variant_id,
                    'movement_type' => 'purchase',
                    'quantity_change' => $quantity,
                    'quantity_before' => $before,
                    'quantity_after' => $after,
                    'unit_cost' => $purchaseItem->unit_cost,
                    'reference_number' => $receiptNumber,
                    'created_by' => $request->user()->id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            $remaining = DB::table('purchase_items')
                ->where('purchase_id', $purchase)
                ->whereRaw('quantity_received < quantity_ordered')
                ->exists();
            DB::table('purchases')->where('id', $purchase)->update([
                'status' => $remaining ? 'partially_received' : 'received',
                'updated_at' => now(),
            ]);

            return ['id' => $receiptId, 'receipt_number' => $receiptNumber];
        });

        return response()->json(['success' => true, 'data' => $receipt], 201);
    }

    public function reports(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'outlet_id' => ['nullable', 'integer'],
        ]);
        $tenantId = $request->user()->tenant_id;
        $from = $validated['from'] ?? now()->startOfMonth()->toDateString();
        $to = $validated['to'] ?? now()->toDateString();
        if (!Schema::hasTable('sales')) {
            abort_unless(
                empty($validated['outlet_id']) ||
                    (int) $validated['outlet_id'] === (int) $tenantId,
                404,
                'Outlet tidak ditemukan.'
            );
            $query = DB::table('transactions')
                ->where('tenant_id', $tenantId)
                ->whereBetween('created_at', [$from.' 00:00:00', $to.' 23:59:59'])
                ->where('status', 'completed');
            $summary = (clone $query)->selectRaw(
                'COUNT(*) as transaction_count, COALESCE(SUM(total), 0) as gross_sales, COALESCE(SUM(discount), 0) as discounts'
            )->first();
            $byDay = (clone $query)
                ->selectRaw('DATE(created_at) as date, COUNT(*) as transactions, SUM(total) as sales')
                ->groupByRaw('DATE(created_at)')
                ->orderBy('date')
                ->get();

            return response()->json([
                'success' => true,
                'data' => [
                    'from' => $from,
                    'to' => $to,
                    'transaction_count' => (int) $summary->transaction_count,
                    'gross_sales' => (float) $summary->gross_sales,
                    'discounts' => (float) $summary->discounts,
                    'by_day' => $byDay,
                ],
            ]);
        }

        $query = DB::table('sales')
            ->where('tenant_id', $tenantId)
            ->whereBetween('sold_at', [$from.' 00:00:00', $to.' 23:59:59'])
            ->where('status', 'completed');
        if (!empty($validated['outlet_id'])) {
            abort_unless(
                DB::table('outlets')->where('id', $validated['outlet_id'])->where('tenant_id', $tenantId)->exists(),
                404,
                'Outlet tidak ditemukan.'
            );
            $query->where('outlet_id', $validated['outlet_id']);
        }
        $summary = (clone $query)->selectRaw(
            'COUNT(*) as transaction_count, COALESCE(SUM(grand_total), 0) as gross_sales, COALESCE(SUM(discount_amount), 0) as discounts'
        )->first();
        $byDay = (clone $query)
            ->selectRaw('DATE(sold_at) as date, COUNT(*) as transactions, SUM(grand_total) as sales')
            ->groupByRaw('DATE(sold_at)')
            ->orderBy('date')
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'from' => $from,
                'to' => $to,
                'transaction_count' => (int) $summary->transaction_count,
                'gross_sales' => (float) $summary->gross_sales,
                'discounts' => (float) $summary->discounts,
                'by_day' => $byDay,
            ],
        ]);
    }

    public function settings(Request $request, int $outlet): JsonResponse
    {
        $tenantId = $request->user()->tenant_id;
        $outletRow = DB::table('outlets')
            ->where('id', $outlet)
            ->where('tenant_id', $tenantId)
            ->first(['id', 'name', 'phone', 'email', 'address', 'currency', 'timezone']);
        abort_unless($outletRow, 404, 'Outlet tidak ditemukan.');
        $settings = DB::table('outlet_settings')->where('outlet_id', $outlet)->first();

        return response()->json([
            'success' => true,
            'data' => ['outlet' => $outletRow, 'settings' => $settings],
        ]);
    }

    public function updateSettings(Request $request, int $outlet): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:30'],
            'email' => ['sometimes', 'nullable', 'email', 'max:255'],
            'address' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'sales_tax_enabled' => ['sometimes', 'boolean'],
            'sales_tax_rate' => ['sometimes', 'numeric', 'min:0', 'max:100'],
            'service_charge_enabled' => ['sometimes', 'boolean'],
            'service_charge_rate' => ['sometimes', 'numeric', 'min:0', 'max:100'],
            'receipt_note' => ['sometimes', 'nullable', 'string', 'max:2000'],
        ]);
        $tenantId = $request->user()->tenant_id;
        abort_unless(
            DB::table('outlets')->where('id', $outlet)->where('tenant_id', $tenantId)->exists(),
            404,
            'Outlet tidak ditemukan.'
        );

        DB::transaction(function () use ($validated, $outlet) {
            $outletFields = array_intersect_key($validated, array_flip(['name', 'phone', 'email', 'address']));
            if ($outletFields) {
                $outletFields['updated_at'] = now();
                DB::table('outlets')->where('id', $outlet)->update($outletFields);
            }
            $settingsFields = array_intersect_key($validated, array_flip([
                'sales_tax_enabled',
                'sales_tax_rate',
                'service_charge_enabled',
                'service_charge_rate',
                'receipt_note',
            ]));
            if ($settingsFields) {
                $settingsFields['updated_at'] = now();
                if (!DB::table('outlet_settings')->where('outlet_id', $outlet)->exists()) {
                    $settingsFields['created_at'] = now();
                }
                DB::table('outlet_settings')->updateOrInsert(['outlet_id' => $outlet], $settingsFields);
            }
        });

        return $this->settings($request, $outlet);
    }
}
