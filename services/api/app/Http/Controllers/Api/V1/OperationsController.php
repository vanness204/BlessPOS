<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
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
        $fields = ['id', 'name', 'is_active'];
        $fields[] = 'parent_id';
        if (Schema::hasColumn('categories', 'description')) $fields[] = 'description';
        $categories = $query->orderBy('name')->get($fields);

        return response()->json(['success' => true, 'data' => $categories]);
    }

    public function storeCategory(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
            'parent_id' => ['nullable', 'integer'],
        ]);
        $tenantId = $request->user()->tenant_id;
        if (! empty($validated['parent_id'])) {
            abort_unless(
                DB::table('categories')
                    ->where('id', $validated['parent_id'])
                    ->where('tenant_id', $tenantId)
                    ->whereNull('parent_id')
                    ->exists(),
                422,
                'Kategori induk tidak valid.'
            );
        }
        $category = [
            'tenant_id' => $tenantId,
            'name' => $validated['name'],
            'slug' => Str::slug($validated['name']).'-'.Str::lower(Str::random(5)),
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ];
        if (! empty($validated['parent_id'])) {
            $category['parent_id'] = $validated['parent_id'];
        }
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
        if (! Schema::hasTable('warehouses')) {
            abort(501, 'Data gudang belum tersedia di website.');
        }

        $validated = $request->validate(['outlet_id' => ['nullable', 'integer']]);
        $tenantId = $request->user()->tenant_id;
        $query = DB::table('warehouses')
            ->where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->whereNull('deleted_at');
        if (! empty($validated['outlet_id'])) {
            if (Schema::hasTable('outlets')) {
                abort_unless(
                    DB::table('outlets')->where('id', $validated['outlet_id'])->where('tenant_id', $tenantId)->exists(),
                    404,
                    'Outlet tidak ditemukan.'
                );
                if (Schema::hasColumn('warehouses', 'outlet_id')) {
                    $query->where(function ($builder) use ($validated) {
                        $builder->whereNull('outlet_id')->orWhere('outlet_id', $validated['outlet_id']);
                    });
                }
            } else {
                abort_unless((int) $validated['outlet_id'] === (int) $tenantId, 404, 'Outlet tidak ditemukan.');
            }
        }

        $fields = ['id', 'code', 'name'];
        if (Schema::hasColumn('warehouses', 'outlet_id')) {
            $fields[] = 'outlet_id';
        }

        return response()->json([
            'success' => true,
            'data' => $query->orderByDesc('is_default')->orderBy('name')->get($fields),
        ]);
    }

    public function storeProduct(Request $request): JsonResponse
    {
        if (! Schema::hasTable('product_variants')) {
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
        if (! empty($validated['category_id'])) {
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
        if (! empty($validated['sku']) && DB::table('product_variants')
            ->where('tenant_id', $tenantId)->where('sku', $validated['sku'])->exists()) {
            throw ValidationException::withMessages(['sku' => 'SKU sudah digunakan tenant ini.']);
        }
        if ((float) ($validated['opening_stock'] ?? 0) > 0 &&
            ! DB::table('outlet_inventory_settings')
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

        if (! empty($validated['category_id'])) {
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
            ! empty($validated['sku']) &&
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
        $query = DB::table('suppliers')
            ->where('tenant_id', $request->user()->tenant_id)
            ->orderBy('name');

        if (Schema::hasColumn('suppliers', 'deleted_at')) {
            $query->whereNull('deleted_at');
        }

        $fields = ['id', 'name'];
        foreach (['code', 'phone', 'email', 'address'] as $field) {
            if (Schema::hasColumn('suppliers', $field)) {
                $fields[] = $field;
            } else {
                $fields[] = DB::raw("NULL as {$field}");
            }
        }
        if (Schema::hasColumn('suppliers', 'contact_person')) {
            $fields[] = 'contact_person';
        } elseif (Schema::hasColumn('suppliers', 'contact_name')) {
            $fields[] = 'contact_name as contact_person';
        } else {
            $fields[] = DB::raw('NULL as contact_person');
        }
        if (Schema::hasColumn('suppliers', 'is_active')) {
            $fields[] = 'is_active';
        } else {
            $fields[] = DB::raw('1 as is_active');
        }

        $suppliers = $query->get($fields);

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
        $supplier = [
            'tenant_id' => $request->user()->tenant_id,
            'name' => $validated['name'],
        ];
        if (Schema::hasColumn('suppliers', 'code')) {
            $supplier['code'] = 'SUP-'.Str::upper(Str::random(8));
        }
        $contactColumn = Schema::hasColumn('suppliers', 'contact_person')
            ? 'contact_person'
            : (Schema::hasColumn('suppliers', 'contact_name') ? 'contact_name' : null);
        if ($contactColumn) {
            $supplier[$contactColumn] = $validated['contact_person'] ?? null;
        }
        foreach (['phone', 'email', 'address'] as $field) {
            if (Schema::hasColumn('suppliers', $field)) {
                $supplier[$field] = $validated[$field] ?? null;
            }
        }
        if (Schema::hasColumn('suppliers', 'is_active')) {
            $supplier['is_active'] = true;
        }
        if (Schema::hasColumn('suppliers', 'created_at')) {
            $supplier['created_at'] = now();
        }
        if (Schema::hasColumn('suppliers', 'updated_at')) {
            $supplier['updated_at'] = now();
        }
        $id = DB::table('suppliers')->insertGetId($supplier);

        return response()->json(['success' => true, 'data' => DB::table('suppliers')->find($id)], 201);
    }

    public function customers(Request $request): JsonResponse
    {
        if (! Schema::hasTable('customers')) {
            abort(501, 'Data pelanggan belum tersedia di website.');
        }

        $customers = DB::table('customers')
            ->where('tenant_id', $request->user()->tenant_id)
            ->whereNull('deleted_at')
            ->orderBy('name')
            ->get(['id', 'code', 'name', 'phone', 'email', 'address', 'opening_balance', 'is_active']);

        return response()->json(['success' => true, 'data' => $customers]);
    }

    public function storeCustomer(Request $request): JsonResponse
    {
        if (! Schema::hasTable('customers')) {
            abort(501, 'Pengelolaan pelanggan belum tersedia di website.');
        }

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

    public function updateCustomerStatus(Request $request, int $customer): JsonResponse
    {
        if (! Schema::hasTable('customers')) {
            abort(501, 'Pengelolaan pelanggan belum tersedia di website.');
        }

        $validated = $request->validate(['is_active' => ['required', 'boolean']]);
        $tenantId = $request->user()->tenant_id;
        $query = DB::table('customers')
            ->where('id', $customer)
            ->where('tenant_id', $tenantId);
        if (Schema::hasColumn('customers', 'deleted_at')) {
            $query->whereNull('deleted_at');
        }
        abort_unless($query->exists(), 404, 'Pelanggan tidak ditemukan.');

        $updates = ['is_active' => (bool) $validated['is_active']];
        if (Schema::hasColumn('customers', 'updated_at')) {
            $updates['updated_at'] = now();
        }
        DB::table('customers')->where('id', $customer)->update($updates);

        return response()->json([
            'success' => true,
            'data' => ['id' => $customer, 'is_active' => (bool) $validated['is_active']],
        ]);
    }

    public function reservations(Request $request, int $outlet): JsonResponse
    {
        if (! Schema::hasTable('reservations')) {
            abort(501, 'Data reservasi belum tersedia di website.');
        }

        $tenantId = $request->user()->tenant_id;
        $this->assertOutletIsAccessible($outlet, $tenantId);

        $query = DB::table('reservations')
            ->where('tenant_id', $tenantId)
            ->orderByDesc('reservation_at');
        if (Schema::hasColumn('reservations', 'outlet_id')) {
            $query->where('outlet_id', $outlet);
        }
        $reservations = $query->limit(100)->get([
            'id', 'customer_name', 'customer_phone', 'reservation_at',
            'guest_count', 'status', 'notes',
        ]);

        return response()->json(['success' => true, 'data' => $reservations]);
    }

    public function storeReservation(Request $request, int $outlet): JsonResponse
    {
        if (! Schema::hasTable('reservations')) {
            abort(501, 'Pencatatan reservasi belum tersedia di website.');
        }

        $validated = $request->validate([
            'customer_name' => ['required', 'string', 'max:180'],
            'customer_phone' => ['nullable', 'string', 'max:30'],
            'reservation_at' => ['required', 'date'],
            'guest_count' => ['required', 'integer', 'min:1', 'max:500'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
        $tenantId = $request->user()->tenant_id;
        $this->assertOutletIsAccessible($outlet, $tenantId);

        $reservation = [
            'tenant_id' => $tenantId,
            'customer_name' => $validated['customer_name'],
            'customer_phone' => $validated['customer_phone'] ?? null,
            'reservation_at' => $validated['reservation_at'],
            'guest_count' => $validated['guest_count'],
            'status' => 'pending',
            'notes' => $validated['notes'] ?? null,
            'created_at' => now(),
            'updated_at' => now(),
        ];
        if (Schema::hasColumn('reservations', 'outlet_id')) {
            $reservation['outlet_id'] = $outlet;
        }
        $id = DB::table('reservations')->insertGetId($reservation);

        return response()->json([
            'success' => true,
            'data' => DB::table('reservations')->find($id),
        ], 201);
    }

    public function updateReservationStatus(Request $request, int $outlet, int $reservation): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'string', 'in:pending,confirmed,arrived,seated,cancelled,completed'],
        ]);
        $tenantId = $request->user()->tenant_id;
        $this->assertOutletIsAccessible($outlet, $tenantId);
        $query = DB::table('reservations')
            ->where('id', $reservation)
            ->where('tenant_id', $tenantId);
        if (Schema::hasColumn('reservations', 'outlet_id')) {
            $query->where('outlet_id', $outlet);
        }
        abort_unless($query->exists(), 404, 'Reservasi tidak ditemukan.');
        DB::table('reservations')->where('id', $reservation)->update([
            'status' => $validated['status'],
            'updated_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'data' => DB::table('reservations')->find($reservation),
        ]);
    }

    public function arriveReservation(Request $request, int $outlet, int $reservation): JsonResponse
    {
        $tenantId = $request->user()->tenant_id;
        $this->assertOutletIsAccessible($outlet, $tenantId);
        $query = DB::table('reservations')
            ->where('id', $reservation)
            ->where('tenant_id', $tenantId);
        if (Schema::hasColumn('reservations', 'outlet_id')) {
            $query->where('outlet_id', $outlet);
        }
        $row = $query->first();
        abort_unless($row, 404, 'Reservasi tidak ditemukan.');
        abort_if(in_array($row->status, ['cancelled', 'completed'], true), 422, 'Reservasi sudah ditutup.');

        DB::table('reservations')->where('id', $reservation)->update([
            'status' => str_ends_with($request->path(), '/seat') ? 'seated' : 'arrived',
            'updated_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'data' => DB::table('reservations')->find($reservation),
        ]);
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

    public function loyaltyBalance(Request $request, int $customer): JsonResponse
    {
        $tenantId = $request->user()->tenant_id;
        abort_unless(
            Schema::hasTable('customers') &&
            DB::table('customers')->where('id', $customer)->where('tenant_id', $tenantId)->exists(),
            404,
            'Pelanggan tidak ditemukan.'
        );
        $balance = DB::table('loyalty_accounts')
            ->where('tenant_id', $tenantId)
            ->where('customer_id', $customer)
            ->value('points_balance') ?? 0;
        $transactions = DB::table('loyalty_transactions')
            ->where('tenant_id', $tenantId)
            ->where('customer_id', $customer)
            ->orderByDesc('created_at')
            ->limit(100)
            ->get(['id', 'type', 'points', 'reference_number', 'notes', 'created_at']);

        return response()->json([
            'success' => true,
            'data' => ['customer_id' => $customer, 'points_balance' => (int) $balance, 'transactions' => $transactions],
        ]);
    }

    public function earnLoyalty(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'customer_id' => ['required', 'integer'],
            'amount' => ['nullable', 'numeric', 'min:0'],
            'points' => ['nullable', 'integer', 'min:1'],
            'reference_number' => ['nullable', 'string', 'max:150'],
            'sale_id' => ['nullable', 'integer'],
        ]);
        $tenantId = $request->user()->tenant_id;
        abort_unless(
            DB::table('customers')->where('id', $validated['customer_id'])->where('tenant_id', $tenantId)->exists(),
            404,
            'Pelanggan tidak ditemukan.'
        );

        $points = (int) ($validated['points'] ?? 0);
        if ($points === 0) {
            $program = DB::table('loyalty_programs')
                ->where('tenant_id', $tenantId)
                ->where('is_active', true)
                ->orderBy('spend_amount')
                ->first();
            if ($program) {
                $points = (int) (floor(((float) ($validated['amount'] ?? 0)) / $program->spend_amount) * $program->points_earned);
            }
        }
        if ($points <= 0) {
            throw ValidationException::withMessages(['points' => 'Tidak ada poin yang dapat diperoleh.']);
        }

        $account = DB::transaction(function () use ($tenantId, $validated, $points) {
            $balance = (int) (DB::table('loyalty_accounts')
                ->where('tenant_id', $tenantId)
                ->where('customer_id', $validated['customer_id'])
                ->value('points_balance') ?? 0);
            DB::table('loyalty_accounts')->updateOrInsert(
                ['tenant_id' => $tenantId, 'customer_id' => $validated['customer_id']],
                ['points_balance' => $balance + $points, 'updated_at' => now(), 'created_at' => now()]
            );
            DB::table('loyalty_transactions')->insert([
                'tenant_id' => $tenantId,
                'customer_id' => $validated['customer_id'],
                'type' => 'earn',
                'points' => $points,
                'sale_id' => $validated['sale_id'] ?? null,
                'reference_number' => $validated['reference_number'] ?? null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return $balance + $points;
        });

        return response()->json([
            'success' => true,
            'data' => ['customer_id' => $validated['customer_id'], 'points_earned' => $points, 'points_balance' => $account],
        ], 201);
    }

    public function redeemLoyalty(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'customer_id' => ['required', 'integer'],
            'points' => ['required', 'integer', 'min:1'],
            'reference_number' => ['nullable', 'string', 'max:150'],
            'sale_id' => ['nullable', 'integer'],
        ]);
        $tenantId = $request->user()->tenant_id;
        abort_unless(
            DB::table('customers')->where('id', $validated['customer_id'])->where('tenant_id', $tenantId)->exists(),
            404,
            'Pelanggan tidak ditemukan.'
        );
        $balance = (int) (DB::table('loyalty_accounts')
            ->where('tenant_id', $tenantId)
            ->where('customer_id', $validated['customer_id'])
            ->value('points_balance') ?? 0);
        throw_if($balance < $validated['points'], ValidationException::withMessages([
            'points' => 'Poin loyalti tidak mencukupi.',
        ]));

        $remaining = DB::transaction(function () use ($tenantId, $validated, $balance) {
            $remaining = $balance - $validated['points'];
            DB::table('loyalty_accounts')->updateOrInsert(
                ['tenant_id' => $tenantId, 'customer_id' => $validated['customer_id']],
                ['points_balance' => $remaining, 'updated_at' => now(), 'created_at' => now()]
            );
            DB::table('loyalty_transactions')->insert([
                'tenant_id' => $tenantId,
                'customer_id' => $validated['customer_id'],
                'type' => 'redeem',
                'points' => -$validated['points'],
                'sale_id' => $validated['sale_id'] ?? null,
                'reference_number' => $validated['reference_number'] ?? null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return $remaining;
        });

        return response()->json([
            'success' => true,
            'data' => ['customer_id' => $validated['customer_id'], 'points_redeemed' => $validated['points'], 'points_balance' => $remaining],
        ]);
    }

    public function giftCards(Request $request, int $outlet): JsonResponse
    {
        $tenantId = $request->user()->tenant_id;
        if (! Schema::hasTable('gift_cards')) {
            abort(501, 'Data gift card belum tersedia di website.');
        }
        $this->assertOutletIsAccessible($outlet, $tenantId);

        $query = DB::table('gift_cards')
            ->where('tenant_id', $tenantId)
            ->orderByDesc('created_at');
        if (Schema::hasColumn('gift_cards', 'outlet_id')) {
            $query->where('outlet_id', $outlet);
        }
        $giftCards = $query->limit(100)->get([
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
        if (! Schema::hasTable('gift_cards')) {
            abort(501, 'Pengelolaan gift card belum tersedia di website.');
        }
        $this->assertOutletIsAccessible($outlet, $tenantId);

        do {
            $code = 'GC-'.Str::upper(Str::random(10));
        } while (DB::table('gift_cards')->where('tenant_id', $tenantId)->where('code', $code)->exists());

        $giftCard = [
            'tenant_id' => $tenantId,
            'code' => $code,
            'recipient_name' => $validated['recipient_name'] ?? null,
            'initial_balance' => $validated['initial_balance'],
            'balance' => $validated['initial_balance'],
            'expires_at' => $validated['expires_at'] ?? null,
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ];
        if (Schema::hasColumn('gift_cards', 'outlet_id')) {
            $giftCard['outlet_id'] = $outlet;
        }
        $id = DB::table('gift_cards')->insertGetId($giftCard);

        return response()->json([
            'success' => true,
            'data' => DB::table('gift_cards')->find($id),
        ], 201);
    }

    public function claimGiftCard(Request $request, int $outlet, int $giftCard): JsonResponse
    {
        $validated = $request->validate([
            'customer_id' => ['nullable', 'integer'],
        ]);
        $tenantId = $request->user()->tenant_id;
        $this->assertOutletIsAccessible($outlet, $tenantId);
        $card = DB::table('gift_cards')
            ->where('id', $giftCard)
            ->where('tenant_id', $tenantId)
            ->first();
        abort_unless($card, 404, 'Gift card tidak ditemukan.');
        abort_if($card->status !== 'active', 422, 'Gift card tidak aktif.');
        if ($card->expires_at && Carbon::parse($card->expires_at)->endOfDay()->isPast()) {
            throw ValidationException::withMessages(['gift_card' => 'Gift card sudah kedaluwarsa.']);
        }
        if (! empty($validated['customer_id'])) {
            abort_unless(
                DB::table('customers')->where('id', $validated['customer_id'])->where('tenant_id', $tenantId)->exists(),
                404,
                'Pelanggan tidak ditemukan.'
            );
            if (Schema::hasColumn('gift_cards', 'customer_id')) {
                DB::table('gift_cards')->where('id', $giftCard)->update([
                    'customer_id' => $validated['customer_id'],
                    'updated_at' => now(),
                ]);
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Gift card berhasil diklaim.',
            'data' => DB::table('gift_cards')->find($giftCard),
        ]);
    }

    public function useGiftCard(Request $request, int $outlet): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:20'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'customer_id' => ['nullable', 'integer'],
            'sale_id' => ['nullable', 'integer'],
        ]);
        $tenantId = $request->user()->tenant_id;
        $this->assertOutletIsAccessible($outlet, $tenantId);
        $result = DB::transaction(function () use ($validated, $tenantId) {
            $card = DB::table('gift_cards')
                ->where('tenant_id', $tenantId)
                ->where('code', $validated['code'])
                ->lockForUpdate()
                ->first();
            abort_unless($card, 404, 'Gift card tidak ditemukan.');
            abort_if($card->status !== 'active', 422, 'Gift card tidak aktif.');
            if ($card->expires_at && Carbon::parse($card->expires_at)->endOfDay()->isPast()) {
                throw ValidationException::withMessages(['code' => 'Gift card sudah kedaluwarsa.']);
            }
            $amount = (float) $validated['amount'];
            if ($amount > (float) $card->balance) {
                throw ValidationException::withMessages(['amount' => 'Saldo gift card tidak mencukupi.']);
            }
            $balance = (float) $card->balance - $amount;
            DB::table('gift_cards')->where('id', $card->id)->update([
                'balance' => $balance,
                'status' => $balance <= 0 ? 'depleted' : 'active',
                'updated_at' => now(),
            ]);
            DB::table('gift_card_transactions')->insert([
                'tenant_id' => $tenantId,
                'gift_card_id' => $card->id,
                'type' => 'use',
                'amount' => $amount,
                'sale_id' => $validated['sale_id'] ?? null,
                'customer_id' => $validated['customer_id'] ?? null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return ['id' => $card->id, 'code' => $card->code, 'used_amount' => $amount, 'balance' => $balance];
        });

        return response()->json(['success' => true, 'data' => $result]);
    }

    public function claimVoucher(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50'],
            'customer_id' => ['nullable', 'integer'],
        ]);
        $tenantId = $request->user()->tenant_id;
        if (! Schema::hasTable('discounts')) {
            abort(501, 'Voucher belum tersedia di website.');
        }
        $discount = DB::table('discounts')
            ->where('tenant_id', $tenantId)
            ->where('code', $validated['code'])
            ->where('is_active', true)
            ->first();
        abort_unless($discount, 404, 'Voucher tidak ditemukan.');
        abort_if($discount->starts_at && Carbon::parse($discount->starts_at)->isFuture(), 422, 'Voucher belum berlaku.');
        abort_if($discount->ends_at && Carbon::parse($discount->ends_at)->isPast(), 422, 'Voucher sudah kedaluwarsa.');
        if (! empty($validated['customer_id'])) {
            abort_unless(
                DB::table('customers')->where('id', $validated['customer_id'])->where('tenant_id', $tenantId)->exists(),
                404,
                'Pelanggan tidak ditemukan.'
            );
        }
        $id = DB::table('voucher_claims')->insertGetId([
            'tenant_id' => $tenantId,
            'discount_id' => $discount->id,
            'customer_id' => $validated['customer_id'] ?? null,
            'code' => $discount->code,
            'status' => 'claimed',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'data' => DB::table('voucher_claims')->find($id),
        ], 201);
    }

    public function useVoucher(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50'],
            'customer_id' => ['nullable', 'integer'],
            'sale_id' => ['nullable', 'integer'],
            'purchase_amount' => ['required', 'numeric', 'min:0'],
        ]);
        $tenantId = $request->user()->tenant_id;
        abort_unless(Schema::hasTable('discounts'), 501, 'Voucher belum tersedia di website.');
        $discount = DB::table('discounts')
            ->where('tenant_id', $tenantId)
            ->where('code', $validated['code'])
            ->where('is_active', true)
            ->first();
        abort_unless($discount, 404, 'Voucher tidak ditemukan.');
        abort_if($discount->starts_at && Carbon::parse($discount->starts_at)->isFuture(), 422, 'Voucher belum berlaku.');
        abort_if($discount->ends_at && Carbon::parse($discount->ends_at)->isPast(), 422, 'Voucher sudah kedaluwarsa.');
        $purchaseAmount = (float) $validated['purchase_amount'];
        abort_if($purchaseAmount < (float) $discount->minimum_purchase, 422, 'Nominal transaksi belum memenuhi minimum voucher.');
        $claimQuery = DB::table('voucher_claims')
            ->where('tenant_id', $tenantId)
            ->where('discount_id', $discount->id)
            ->where('code', $validated['code'])
            ->where('status', 'claimed');
        if (! empty($validated['customer_id'])) {
            $claimQuery->where('customer_id', $validated['customer_id']);
        }
        $claim = $claimQuery->lockForUpdate()->first();
        abort_unless($claim, 404, 'Voucher belum diklaim atau sudah digunakan.');

        $discountAmount = $discount->type === 'percentage'
            ? $purchaseAmount * ((float) $discount->value / 100)
            : (float) $discount->value;
        if ($discount->maximum_discount !== null) {
            $discountAmount = min($discountAmount, (float) $discount->maximum_discount);
        }
        $discountAmount = min($discountAmount, $purchaseAmount);
        DB::transaction(function () use ($claim, $validated) {
            DB::table('voucher_claims')->where('id', $claim->id)->update([
                'status' => 'used',
                'used_at' => now(),
                'sale_id' => $validated['sale_id'] ?? null,
                'updated_at' => now(),
            ]);
            if (Schema::hasColumn('discounts', 'used_count')) {
                DB::table('discounts')->where('id', $claim->discount_id)->increment('used_count');
            }
        });

        return response()->json([
            'success' => true,
            'data' => [
                'code' => $discount->code,
                'discount_amount' => $discountAmount,
                'final_amount' => max(0, $purchaseAmount - $discountAmount),
            ],
        ]);
    }

    public function inventory(Request $request, int $outlet): JsonResponse
    {
        $tenantId = $request->user()->tenant_id;
        if (! Schema::hasTable('product_variants')) {
            $this->assertOutletIsAccessible($outlet, $tenantId);
            abort_unless(
                Schema::hasColumn('products', 'stock'),
                501,
                'Data stok belum tersedia pada produk website.'
            );

            $query = DB::table('products')->where('tenant_id', $tenantId);
            if (Schema::hasColumn('products', 'is_active')) {
                $query->where('is_active', true);
            }
            if (Schema::hasColumn('products', 'deleted_at')) {
                $query->whereNull('deleted_at');
            }
            $fields = ['id', 'name'];
            foreach (['sku', 'stock', 'cost_price', 'minimum_stock'] as $field) {
                $fields[] = Schema::hasColumn('products', $field)
                    ? $field
                    : DB::raw("NULL as {$field}");
            }
            $items = $query->orderBy('name')->get($fields)->map(fn ($product) => [
                'id' => $product->id,
                'product_id' => $product->id,
                'product_name' => $product->name,
                'variant_id' => $product->id,
                'variant_name' => 'Reguler',
                'sku' => $product->sku,
                'quantity_on_hand' => (float) $product->stock,
                'quantity_reserved' => 0,
                'average_cost' => (float) ($product->cost_price ?? 0),
                'minimum_stock' => $product->minimum_stock,
                'stock_status' => (float) $product->stock <= 0
                    ? 'Habis'
                    : (((float) $product->stock <= (float) ($product->minimum_stock ?? 0)) ? 'Stok Menipis' : 'Tersedia'),
            ]);

            return response()->json([
                'success' => true,
                'data' => [
                    'warehouse_id' => null,
                    'tracking_enabled' => true,
                    'items' => $items,
                    'movements' => [],
                ],
            ]);
        }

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
        if (Schema::hasColumn('products', 'minimum_stock')) {
            $items = $items->map(function ($item) {
                $minimum = (float) (DB::table('products')->where('id', $item->product_id)->value('minimum_stock') ?? 0);
                $onHand = (float) $item->quantity_on_hand;
                $item->minimum_stock = $minimum;
                $item->stock_status = $onHand <= 0
                    ? 'Habis'
                    : ($onHand <= $minimum ? 'Stok Menipis' : 'Tersedia');

                return $item;
            });
        }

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
        if (! Schema::hasTable('product_variants')) {
            return $this->adjustWebsiteInventory($request, $outlet);
        }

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
        if (! Schema::hasColumn('attendances', 'outlet_id')) {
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
            'status' => ['required', 'in:present,late,leave,absent,alpha'],
            'notes' => ['required_if:status,late', 'nullable', 'string', 'max:2000'],
        ]);
        $tenantId = $request->user()->tenant_id;
        if (! Schema::hasColumn('attendances', 'outlet_id')) {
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
            if (! $existing) {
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
        if (! DB::table('attendances')->where($attendanceKey)->exists()) {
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
        if (! Schema::hasTable('purchases')) {
            abort(501, 'Data pembelian belum tersedia di website.');
        }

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
        if (! Schema::hasTable('purchases')) {
            abort(501, 'Data pembelian belum tersedia di website.');
        }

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
        if (! Schema::hasTable('product_variants')) {
            $items = DB::table('purchase_items')
                ->join('products', 'products.id', '=', 'purchase_items.product_id')
                ->where('purchase_items.purchase_id', $purchase)
                ->where('products.tenant_id', $request->user()->tenant_id)
                ->get([
                    'purchase_items.id',
                    'purchase_items.product_id as variant_id',
                    'products.name as product_name',
                    DB::raw("'Reguler' as variant_name"),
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
        if (! Schema::hasTable('purchases')) {
            abort(501, 'Pencatatan pembelian belum tersedia di website.');
        }
        if (! Schema::hasTable('product_variants')) {
            return $this->storeWebsitePurchase($request);
        }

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
        if (! empty($validated['outlet_id'])) {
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
                if (! $variant) {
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

    private function storeWebsitePurchase(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'supplier_id' => ['required', 'integer'],
            'warehouse_id' => ['required', 'integer'],
            'outlet_id' => ['nullable', 'integer'],
            'purchase_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.variant_id' => ['required', 'integer'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.unit_cost' => ['required', 'numeric', 'min:0'],
        ]);
        $tenantId = (int) $request->user()->tenant_id;
        if (! empty($validated['outlet_id'])) {
            abort_unless((int) $validated['outlet_id'] === $tenantId, 404, 'Outlet tidak ditemukan.');
        }

        $supplierQuery = DB::table('suppliers')
            ->where('id', $validated['supplier_id'])
            ->where('tenant_id', $tenantId);
        if (Schema::hasColumn('suppliers', 'deleted_at')) {
            $supplierQuery->whereNull('deleted_at');
        }
        if (Schema::hasColumn('suppliers', 'is_active')) {
            $supplierQuery->where('is_active', true);
        }
        abort_unless($supplierQuery->exists(), 404, 'Supplier tidak ditemukan.');
        abort_unless(
            DB::table('warehouses')
                ->where('id', $validated['warehouse_id'])
                ->where('tenant_id', $tenantId)
                ->where('is_active', true)
                ->whereNull('deleted_at')
                ->exists(),
            404,
            'Gudang tidak ditemukan.'
        );

        $productIds = array_column($validated['items'], 'variant_id');
        if (count($productIds) !== count(array_unique($productIds))) {
            throw ValidationException::withMessages([
                'items' => 'Setiap produk hanya boleh dicantumkan satu kali dalam pembelian.',
            ]);
        }

        $products = [];
        $total = 0.0;
        foreach ($validated['items'] as $item) {
            $productQuery = DB::table('products')
                ->where('id', $item['variant_id'])
                ->where('tenant_id', $tenantId);
            if (Schema::hasColumn('products', 'is_active')) {
                $productQuery->where('is_active', true);
            }
            if (Schema::hasColumn('products', 'deleted_at')) {
                $productQuery->whereNull('deleted_at');
            }
            $product = $productQuery->first(['id', 'name']);
            if (! $product) {
                throw ValidationException::withMessages([
                    'items' => 'Produk tidak ditemukan atau tidak aktif.',
                ]);
            }
            $subtotal = (float) $item['quantity'] * (float) $item['unit_cost'];
            $total += $subtotal;
            $products[] = [$item, $product, $subtotal];
        }

        $purchase = DB::transaction(function () use ($validated, $tenantId, $total, $products) {
            $number = 'PO-'.now()->format('YmdHis').'-'.Str::upper(Str::random(4));
            $purchaseId = DB::table('purchases')->insertGetId([
                'tenant_id' => $tenantId,
                'supplier_id' => $validated['supplier_id'],
                'warehouse_id' => $validated['warehouse_id'],
                'purchase_number' => $number,
                'purchase_date' => $validated['purchase_date'],
                'status' => 'ordered',
                'payment_status' => 'unpaid',
                'total_amount' => $total,
                'notes' => $validated['notes'] ?? null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            foreach ($products as [$item, $product, $subtotal]) {
                DB::table('purchase_items')->insert([
                    'purchase_id' => $purchaseId,
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'quantity_ordered' => $item['quantity'],
                    'quantity_received' => 0,
                    'unit_cost' => $item['unit_cost'],
                    'subtotal' => $subtotal,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            return DB::table('purchases')->where('id', $purchaseId)->first();
        });

        return response()->json(['success' => true, 'data' => $purchase], 201);
    }

    public function recordPurchasePayment(Request $request, int $purchase): JsonResponse
    {
        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'reference_number' => ['nullable', 'string', 'max:150'],
        ]);
        $tenantId = $request->user()->tenant_id;
        $purchaseRow = DB::table('purchases')
            ->where('id', $purchase)
            ->where('tenant_id', $tenantId)
            ->lockForUpdate()
            ->first();
        abort_unless($purchaseRow, 404, 'Pembelian tidak ditemukan.');
        $paidBefore = (float) ($purchaseRow->paid_amount ?? 0);
        $paidAfter = $paidBefore + (float) $validated['amount'];
        $total = (float) $purchaseRow->total_amount;
        abort_if($paidAfter > $total + 0.0001, 422, 'Jumlah pembayaran melebihi total pembelian.');
        $paymentStatus = $paidAfter >= $total ? 'paid' : 'partial';
        $updates = [
            'payment_status' => $paymentStatus,
            'updated_at' => now(),
        ];
        if (isset($purchaseRow->paid_amount)) {
            $updates['paid_amount'] = $paidAfter;
        }
        DB::table('purchases')->where('id', $purchase)->update($updates);

        return response()->json([
            'success' => true,
            'data' => DB::table('purchases')->find($purchase),
        ]);
    }

    public function receivePurchase(Request $request, int $purchase): JsonResponse
    {
        if (! Schema::hasTable('purchases')) {
            abort(501, 'Penerimaan pembelian belum tersedia di website.');
        }
        if (! Schema::hasTable('product_variants')) {
            return $this->receiveWebsitePurchase($request, $purchase);
        }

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
            abort_if(
                $purchaseRow->payment_status !== 'paid',
                422,
                'Pembayaran pembelian harus dikonfirmasi sebelum stok diterima.'
            );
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

    private function receiveWebsitePurchase(Request $request, int $purchase): JsonResponse
    {
        $validated = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.purchase_item_id' => ['required', 'integer'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
        ]);
        $tenantId = (int) $request->user()->tenant_id;

        $result = DB::transaction(function () use ($validated, $tenantId, $purchase) {
            $purchaseRow = DB::table('purchases')
                ->where('id', $purchase)
                ->where('tenant_id', $tenantId)
                ->lockForUpdate()
                ->first();
            abort_unless($purchaseRow, 404, 'Pembelian tidak ditemukan.');
            abort_if(
                $purchaseRow->payment_status !== 'paid',
                422,
                'Pembayaran pembelian harus dikonfirmasi sebelum stok diterima.'
            );
            abort_if(
                in_array($purchaseRow->status, ['received', 'cancelled'], true),
                422,
                'Pembelian tidak dapat diterima lagi.'
            );
            $received = [];
            foreach ($validated['items'] as $item) {
                $purchaseItem = DB::table('purchase_items')
                    ->where('id', $item['purchase_item_id'])
                    ->where('purchase_id', $purchase)
                    ->lockForUpdate()
                    ->first();
                abort_unless($purchaseItem, 404, 'Item pembelian tidak ditemukan.');
                $quantity = (int) $item['quantity'];
                $remaining = $purchaseItem->quantity_ordered - $purchaseItem->quantity_received;
                abort_if($quantity > $remaining, 422, 'Jumlah penerimaan melebihi sisa pesanan.');

                $product = DB::table('products')
                    ->where('id', $purchaseItem->product_id)
                    ->where('tenant_id', $tenantId)
                    ->lockForUpdate()
                    ->first(['id', 'stock']);
                abort_unless($product, 404, 'Produk pembelian tidak ditemukan.');
                DB::table('products')->where('id', $product->id)->update([
                    'stock' => $product->stock + $quantity,
                    'updated_at' => now(),
                ]);
                DB::table('purchase_items')->where('id', $purchaseItem->id)->update([
                    'quantity_received' => $purchaseItem->quantity_received + $quantity,
                    'updated_at' => now(),
                ]);
                $received[] = $purchaseItem->id;
            }

            $hasRemaining = DB::table('purchase_items')
                ->where('purchase_id', $purchase)
                ->whereRaw('quantity_received < quantity_ordered')
                ->exists();
            DB::table('purchases')->where('id', $purchase)->update([
                'status' => $hasRemaining ? 'partially_received' : 'received',
                'updated_at' => now(),
            ]);

            return ['purchase_id' => $purchase, 'received_item_ids' => $received];
        });

        return response()->json(['success' => true, 'data' => $result], 201);
    }

    public function reports(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'outlet_id' => ['nullable', 'integer'],
            'type' => ['nullable', 'string', 'in:sales,attendance,purchases'],
        ]);
        $tenantId = $request->user()->tenant_id;
        $from = $validated['from'] ?? now()->startOfMonth()->toDateString();
        $to = $validated['to'] ?? now()->toDateString();
        $type = $validated['type'] ?? 'sales';
        if ($type === 'attendance') {
            abort_unless(Schema::hasTable('attendances'), 501, 'Data absensi belum tersedia.');
            $query = DB::table('attendances')
                ->join('employees', 'employees.id', '=', 'attendances.employee_id')
                ->where('attendances.tenant_id', $tenantId)
                ->whereBetween('attendances.attendance_date', [$from, $to])
                ->orderBy('attendances.attendance_date')
                ->orderBy('employees.name');
            if (! empty($validated['outlet_id'])) {
                $this->assertOutletIsAccessible((int) $validated['outlet_id'], $tenantId);
                if (Schema::hasColumn('attendances', 'outlet_id')) {
                    $query->where('attendances.outlet_id', $validated['outlet_id']);
                }
            }
            $rows = $query->get([
                'attendances.attendance_date',
                'employees.name as employee_name',
                'attendances.status',
                'attendances.check_in_at',
                'attendances.check_out_at',
                'attendances.notes',
            ]);

            return response()->json([
                'success' => true,
                'data' => ['from' => $from, 'to' => $to, 'type' => 'attendance', 'rows' => $rows],
            ]);
        }
        if ($type === 'purchases') {
            abort_unless(Schema::hasTable('purchases'), 501, 'Data pembelian belum tersedia.');
            $rows = DB::table('purchases')
                ->where('tenant_id', $tenantId)
                ->whereBetween('purchase_date', [$from, $to])
                ->orderByDesc('purchase_date')
                ->get(['id', 'purchase_number', 'purchase_date', 'status', 'payment_status', 'total_amount', 'paid_amount']);

            return response()->json([
                'success' => true,
                'data' => ['from' => $from, 'to' => $to, 'type' => 'purchases', 'rows' => $rows],
            ]);
        }
        if (! Schema::hasTable('sales')) {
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
        if (! empty($validated['outlet_id'])) {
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
        if (! Schema::hasTable('outlets')) {
            $this->assertOutletIsAccessible($outlet, $tenantId);
            $tenant = DB::table('tenants')
                ->where('id', $tenantId)
                ->first(['id', 'name', 'phone', 'email', 'address']);
            abort_unless($tenant, 404, 'Tenant tidak ditemukan.');

            return response()->json([
                'success' => true,
                'data' => ['outlet' => $tenant, 'settings' => null],
            ]);
        }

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
        if (! Schema::hasTable('outlets')) {
            $this->assertOutletIsAccessible($outlet, $tenantId);
            $supportedFields = ['name', 'phone', 'email', 'address'];
            if (array_diff(array_keys($validated), $supportedFields)) {
                throw ValidationException::withMessages([
                    'settings' => 'Pengaturan pajak dan layanan belum tersedia pada website.',
                ]);
            }

            $tenantFields = array_intersect_key($validated, array_flip($supportedFields));
            if (Schema::hasColumn('tenants', 'updated_at')) {
                $tenantFields['updated_at'] = now();
            }
            if ($tenantFields) {
                DB::table('tenants')
                    ->where('id', $tenantId)
                    ->update($tenantFields);
            }

            return $this->settings($request, $outlet);
        }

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
                if (! DB::table('outlet_settings')->where('outlet_id', $outlet)->exists()) {
                    $settingsFields['created_at'] = now();
                }
                DB::table('outlet_settings')->updateOrInsert(['outlet_id' => $outlet], $settingsFields);
            }
        });

        return $this->settings($request, $outlet);
    }

    private function adjustWebsiteInventory(Request $request, int $outlet): JsonResponse
    {
        $validated = $request->validate([
            'variant_id' => ['required', 'integer'],
            'counted_quantity' => ['required', 'integer', 'min:0'],
            'reason' => ['required', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
        $tenantId = (int) $request->user()->tenant_id;
        $this->assertOutletIsAccessible($outlet, $tenantId);
        abort_unless(
            Schema::hasColumn('products', 'stock'),
            501,
            'Penyesuaian stok belum tersedia pada produk website.'
        );

        $adjustment = DB::transaction(function () use ($validated, $tenantId) {
            $product = DB::table('products')
                ->where('id', $validated['variant_id'])
                ->where('tenant_id', $tenantId)
                ->when(
                    Schema::hasColumn('products', 'is_active'),
                    fn ($query) => $query->where('is_active', true)
                )
                ->lockForUpdate()
                ->first(['id', 'stock']);
            abort_unless($product, 404, 'Produk tidak ditemukan.');

            $before = (int) $product->stock;
            $after = (int) $validated['counted_quantity'];
            $fields = ['stock' => $after];
            if (Schema::hasColumn('products', 'updated_at')) {
                $fields['updated_at'] = now();
            }
            DB::table('products')->where('id', $product->id)->update($fields);

            return [
                'id' => $product->id,
                'quantity_change' => $after - $before,
                'product_id' => $product->id,
            ];
        });

        return response()->json(['success' => true, 'data' => $adjustment], 201);
    }

    private function assertOutletIsAccessible(int $outlet, int $tenantId): void
    {
        if (Schema::hasTable('outlets')) {
            abort_unless(
                DB::table('outlets')
                    ->where('id', $outlet)
                    ->where('tenant_id', $tenantId)
                    ->exists(),
                404,
                'Outlet tidak ditemukan.'
            );

            return;
        }

        abort_unless($outlet === $tenantId, 404, 'Outlet tidak ditemukan.');
    }
}
