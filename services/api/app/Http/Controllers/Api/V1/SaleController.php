<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SaleController extends Controller
{
    public function show(Request $request, int $sale): JsonResponse
    {
        $tenantId = $request->user()->tenant_id;
        if (! Schema::hasTable('sales')) {
            $transaction = DB::table('transactions')
                ->where('id', $sale)
                ->where('tenant_id', $tenantId)
                ->first();
            abort_if(! $transaction, 404, 'Transaksi tidak ditemukan.');

            $data = (array) $transaction;
            $data['outlet_id'] = $transaction->tenant_id;
            $data['grand_total'] = $transaction->total;
            $data['sold_at'] = $transaction->created_at;
            $data['items'] = DB::table('transaction_items')
                ->where('transaction_id', $transaction->id)
                ->orderBy('id')
                ->get([
                    'id', 'product_id', 'product_name', 'quantity',
                    'unit_price', 'subtotal',
                ]);

            return response()->json(['success' => true, 'data' => $data]);
        }

        $saleRecord = DB::table('sales')
            ->where('id', $sale)
            ->where('tenant_id', $tenantId)
            ->first();
        abort_if(! $saleRecord, 404, 'Transaksi tidak ditemukan.');

        $data = (array) $saleRecord;
        $data['items'] = DB::table('sale_items')
            ->where('sale_id', $saleRecord->id)
            ->where('tenant_id', $tenantId)
            ->orderBy('id')
            ->get([
                'id', 'product_id', 'product_variant_id', 'product_name',
                'variant_name', 'quantity', 'unit_price', 'discount_amount',
                'tax_amount', 'subtotal', 'total',
            ]);
        $data['payments'] = DB::table('sale_payments')
            ->where('sale_id', $saleRecord->id)
            ->where('tenant_id', $tenantId)
            ->orderBy('id')
            ->get([
                'id', 'payment_method_name', 'amount', 'reference_number',
                'status', 'paid_at',
            ]);

        return response()->json(['success' => true, 'data' => $data]);
    }

    public function index(Request $request): JsonResponse
    {
        if (! Schema::hasTable('sales')) {
            $sales = DB::table('transactions')
                ->where('tenant_id', $request->user()->tenant_id)
                ->orderByDesc('created_at')
                ->limit(100)
                ->get([
                    'id', 'tenant_id', 'employee_id', 'invoice_number', 'status',
                    'total', 'paid_amount', 'change_amount', 'payment_method',
                    'reference_number', 'created_at',
                ])
                ->map(function ($sale) {
                    $sale->outlet_id = $sale->tenant_id;
                    $sale->payment_status = $sale->status === 'completed' ? 'paid' : 'unpaid';
                    $sale->grand_total = $sale->total;
                    $sale->sold_at = $sale->created_at;

                    return $sale;
                });

            return response()->json(['success' => true, 'data' => $sales]);
        }

        $sales = DB::table('sales')
            ->where('tenant_id', $request->user()->tenant_id)
            ->orderByDesc('sold_at')
            ->limit(100)
            ->get([
                'id', 'invoice_number', 'outlet_id', 'employee_id',
                'status', 'payment_status', 'grand_total', 'paid_amount',
                'change_amount', 'sold_at',
            ]);

        return response()->json(['success' => true, 'data' => $sales]);
    }

    public function store(Request $request): JsonResponse
    {
        if (! Schema::hasTable('sales')) {
            return $this->storeWebsiteTransaction($request);
        }

        $validated = $request->validate([
            'outlet_id' => ['required', 'integer', 'exists:outlets,id'],
            'employee_id' => ['nullable', 'integer', 'exists:employees,id'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.variant_id' => ['required', 'integer', 'exists:product_variants,id'],
            'items.*.quantity' => ['required', 'numeric', 'min:0.0001'],
            'items.*.note' => ['nullable', 'string', 'max:500'],
            'payment_method' => ['required', 'string', 'max:50'],
            'paid_amount' => ['required', 'numeric', 'min:0'],
            'reference_number' => [
                'nullable',
                'string',
                'max:150',
                Rule::requiredIf(fn () => $request->input('payment_method') !== 'Tunai'),
            ],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'customer_id' => ['nullable', 'integer'],
            'voucher_code' => ['nullable', 'string', 'max:50'],
            'gift_card_code' => ['nullable', 'string', 'max:20'],
            'customer_id' => ['nullable', 'integer'],
            'voucher_code' => ['nullable', 'string', 'max:50'],
            'gift_card_code' => ['nullable', 'string', 'max:20'],
            'local_id' => ['nullable', 'string', 'max:100'],
            'device_identifier' => ['nullable', 'string', 'max:100'],
            'table_session_id' => ['nullable', 'integer'],
        ]);

        $tenantId = $request->user()->tenant_id;
        $outlet = DB::table('outlets')->where('id', $validated['outlet_id'])->where('tenant_id', $tenantId)->first();
        abort_if(! $outlet, 403, 'Outlet tidak termasuk tenant ini.');

        if (! empty($validated['employee_id'])) {
            $employeeExists = DB::table('employees')
                ->where('id', $validated['employee_id'])
                ->where('tenant_id', $tenantId)
                ->where('outlet_id', $outlet->id)
                ->where('status', 'active')
                ->exists();
            abort_unless($employeeExists, 422, 'Karyawan tidak terdaftar pada outlet ini.');
        }

        if (! empty($validated['local_id'])) {
            $existing = DB::table('sales')->where('tenant_id', $tenantId)->where('local_id', $validated['local_id'])->first();
            if ($existing) {
                return response()->json(['success' => true, 'message' => 'Transaksi sudah tersinkronisasi.', 'data' => $existing]);
            }
        }

        $pricedItems = [];
        $subtotal = 0;
        foreach ($validated['items'] as $item) {
            $product = DB::table('products')
                ->where('id', $item['product_id'])
                ->where('tenant_id', $tenantId)
                ->where('is_active', true)
                ->whereNull('deleted_at')
                ->first();
            $variant = DB::table('product_variants')
                ->where('id', $item['variant_id'])
                ->where('product_id', $item['product_id'])
                ->where('tenant_id', $tenantId)
                ->where('is_active', true)
                ->whereNull('deleted_at')
                ->first();
            $availableAtOutlet = DB::table('product_outlets')
                ->where('tenant_id', $tenantId)
                ->where('outlet_id', $outlet->id)
                ->where('product_id', $item['product_id'])
                ->where('is_available', true)
                ->exists();
            $price = DB::table('outlet_product_prices')
                ->where('tenant_id', $tenantId)
                ->where('outlet_id', $outlet->id)
                ->where('product_variant_id', $item['variant_id'])
                ->where('is_active', true)
                ->first();

            if (! $product || ! $variant || ! $availableAtOutlet || ! $price) {
                throw ValidationException::withMessages([
                    'items' => 'Produk tidak tersedia pada outlet atau harga belum diatur.',
                ]);
            }

            $item['unit_price'] = (float) $price->selling_price;
            $item['unit_cost'] = (float) ($price->cost_price ?? 0);
            $item['product_name'] = $product->name;
            $item['variant_name'] = $variant->name;
            $subtotal += $item['unit_price'] * (float) $item['quantity'];
            $pricedItems[] = $item;
        }

        $discount = (float) ($validated['discount_amount'] ?? 0);
        if (! empty($validated['voucher_code'])) {
            $voucher = DB::table('discounts')
                ->where('tenant_id', $tenantId)
                ->where('code', $validated['voucher_code'])
                ->where('is_active', true)
                ->first();
            abort_unless($voucher, 422, 'Voucher tidak valid.');
            $voucherAmount = $voucher->type === 'percentage'
                ? $subtotal * ((float) $voucher->value / 100)
                : (float) $voucher->value;
            if ($voucher->maximum_discount !== null) {
                $voucherAmount = min($voucherAmount, (float) $voucher->maximum_discount);
            }
            $discount += min($voucherAmount, $subtotal - $discount);
        }
        if (! empty($validated['gift_card_code'])) {
            $giftCard = DB::table('gift_cards')
                ->where('tenant_id', $tenantId)
                ->where('code', $validated['gift_card_code'])
                ->where('status', 'active')
                ->first();
            abort_unless($giftCard, 422, 'Gift card tidak valid.');
            $giftAmount = min((float) $giftCard->balance, max(0, $subtotal - $discount));
            $discount += $giftAmount;
        }
        $grandTotal = max(0, $subtotal - $discount);
        $paidAmount = (float) $validated['paid_amount'];
        if ($paidAmount < $grandTotal) {
            throw ValidationException::withMessages(['paid_amount' => 'Jumlah pembayaran kurang dari total transaksi.']);
        }

        $sale = DB::transaction(function () use ($validated, $pricedItems, $tenantId, $outlet, $subtotal, $discount, $grandTotal, $paidAmount, $request) {
            $tableSession = $this->tableSessionForSale(
                $validated['table_session_id'] ?? null,
                $tenantId,
                (int) $outlet->id
            );
            $invoice = 'INV-'.now()->format('YmdHis').'-'.Str::upper(Str::random(4));
            $saleId = DB::table('sales')->insertGetId([
                'tenant_id' => $tenantId,
                'outlet_id' => $validated['outlet_id'],
                'table_session_id' => $tableSession?->id,
                'employee_id' => $validated['employee_id'] ?? null,
                'cashier_user_id' => $request->user()->id,
                'invoice_number' => $invoice,
                'currency' => 'IDR',
                'local_id' => isset($validated['local_id']) ? $validated['local_id'] : null,
                'source' => 'pos',
                'status' => 'completed',
                'payment_status' => 'paid',
                'sold_at' => now(),
                'synced_at' => now(),
                'item_count' => array_sum(array_column($pricedItems, 'quantity')),
                'subtotal' => $subtotal,
                'discount_amount' => $discount,
                'tax_amount' => 0,
                'service_charge' => 0,
                'rounding_amount' => 0,
                'grand_total' => $grandTotal,
                'paid_amount' => $paidAmount,
                'change_amount' => $paidAmount - $grandTotal,
                'refunded_amount' => 0,
                'device_identifier' => $validated['device_identifier'] ?? null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $inventory = DB::table('outlet_inventory_settings')
                ->where('tenant_id', $tenantId)
                ->where('outlet_id', $outlet->id)
                ->first();
            $warehouseId = $inventory?->default_warehouse_id;

            foreach ($pricedItems as $item) {
                $quantity = (float) $item['quantity'];
                $unitPrice = (float) $item['unit_price'];
                $balance = $warehouseId
                    ? DB::table('stock_balances')
                        ->where('tenant_id', $tenantId)
                        ->where('warehouse_id', $warehouseId)
                        ->where('product_variant_id', $item['variant_id'])
                        ->lockForUpdate()
                        ->first()
                    : null;

                if ($inventory?->stock_tracking_enabled && ! $inventory->allow_negative_stock &&
                    (! $balance || ((float) $balance->quantity_on_hand - (float) $balance->quantity_reserved) < $quantity)) {
                    throw ValidationException::withMessages([
                        'items' => "Stok {$item['product_name']} tidak mencukupi.",
                    ]);
                }

                $saleItemData = [
                    'tenant_id' => $tenantId,
                    'sale_id' => $saleId,
                    'product_id' => $item['product_id'],
                    'product_variant_id' => $item['variant_id'] ?? null,
                    'product_name' => $item['product_name'],
                    'variant_name' => $item['variant_name'],
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'unit_cost' => $item['unit_cost'],
                    'discount_amount' => 0,
                    'tax_amount' => 0,
                    'subtotal' => $quantity * $unitPrice,
                    'total' => $quantity * $unitPrice,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
                if (Schema::hasColumn('sale_items', 'note')) {
                    $saleItemData['note'] = $item['note'] ?? null;
                }
                DB::table('sale_items')->insert($saleItemData);

                if ($balance && $inventory?->stock_tracking_enabled) {
                    $quantityAfter = (float) $balance->quantity_on_hand - $quantity;
                    DB::table('stock_balances')->where('id', $balance->id)->update([
                        'quantity_on_hand' => $quantityAfter,
                        'updated_at' => now(),
                    ]);
                    DB::table('stock_movements')->insert([
                        'tenant_id' => $tenantId,
                        'warehouse_id' => $warehouseId,
                        'product_variant_id' => $item['variant_id'],
                        'movement_type' => 'sale',
                        'quantity_change' => -$quantity,
                        'quantity_before' => $balance->quantity_on_hand,
                        'quantity_after' => $quantityAfter,
                        'unit_cost' => $item['unit_cost'],
                        'reference_number' => $invoice,
                        'created_by' => $request->user()->id,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }

            $isCash = strtolower($validated['payment_method']) === 'tunai';
            DB::table('sale_payments')->insert([
                'tenant_id' => $tenantId,
                'sale_id' => $saleId,
                'payment_method_name' => $validated['payment_method'],
                'payment_type' => $isCash ? 'cash' : 'digital',
                'amount' => $grandTotal,
                'reference_number' => $validated['reference_number'] ?? null,
                'status' => 'completed',
                'paid_at' => now(),
                'metadata' => json_encode([
                    'confirmation_source' => $isCash ? 'cashier_cash' : 'cashier_manual',
                ]),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            if (! empty($validated['gift_card_code'])) {
                $giftCard = DB::table('gift_cards')
                    ->where('tenant_id', $tenantId)
                    ->where('code', $validated['gift_card_code'])
                    ->lockForUpdate()
                    ->first();
                if ($giftCard && $giftCard->status === 'active') {
                    $giftAmount = min((float) $giftCard->balance, $discount);
                    $balance = (float) $giftCard->balance - $giftAmount;
                    DB::table('gift_cards')->where('id', $giftCard->id)->update([
                        'balance' => $balance,
                        'status' => $balance <= 0 ? 'depleted' : 'active',
                        'updated_at' => now(),
                    ]);
                    DB::table('gift_card_transactions')->insert([
                        'tenant_id' => $tenantId,
                        'gift_card_id' => $giftCard->id,
                        'type' => 'use',
                        'amount' => $giftAmount,
                        'sale_id' => $saleId,
                        'customer_id' => $validated['customer_id'] ?? null,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
            if (! empty($validated['voucher_code'])) {
                DB::table('voucher_claims')
                    ->where('tenant_id', $tenantId)
                    ->where('code', $validated['voucher_code'])
                    ->where('status', 'claimed')
                    ->update([
                        'status' => 'used',
                        'used_at' => now(),
                        'sale_id' => $saleId,
                        'updated_at' => now(),
                    ]);
            }
            if (! empty($validated['customer_id'])) {
                $loyaltyAccount = DB::table('loyalty_accounts')
                    ->where('tenant_id', $tenantId)
                    ->where('customer_id', $validated['customer_id'])
                    ->first();
                $loyaltyProgram = DB::table('loyalty_programs')
                    ->where('tenant_id', $tenantId)
                    ->where('is_active', true)
                    ->orderBy('spend_amount')
                    ->first();
                $points = $loyaltyProgram
                    ? (int) (floor($grandTotal / (float) $loyaltyProgram->spend_amount) * $loyaltyProgram->points_earned)
                    : 0;
                if ($points > 0) {
                    $balance = (int) ($loyaltyAccount->points_balance ?? 0) + $points;
                    DB::table('loyalty_accounts')->updateOrInsert(
                        ['tenant_id' => $tenantId, 'customer_id' => $validated['customer_id']],
                        ['points_balance' => $balance, 'updated_at' => now(), 'created_at' => now()]
                    );
                    DB::table('loyalty_transactions')->insert([
                        'tenant_id' => $tenantId,
                        'customer_id' => $validated['customer_id'],
                        'type' => 'earn',
                        'points' => $points,
                        'sale_id' => $saleId,
                        'reference_number' => $invoice,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }

            if ($tableSession) {
                DB::table('table_sessions')->where('id', $tableSession->id)->update([
                    'total_amount' => (float) $tableSession->total_amount + $grandTotal,
                    'updated_at' => now(),
                ]);
            }

            return DB::table('sales')->where('id', $saleId)->first();
        });

        return response()->json([
            'success' => true,
            'message' => 'Transaksi berhasil disimpan.',
            'data' => $sale,
        ], 201);
    }

    private function storeWebsiteTransaction(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'outlet_id' => ['required', 'integer'],
            'employee_id' => ['nullable', 'integer'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer'],
            'items.*.variant_id' => ['nullable', 'integer'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.note' => ['nullable', 'string', 'max:500'],
            'payment_method' => ['required', 'string', 'max:50'],
            'paid_amount' => ['required', 'numeric', 'min:0'],
            'reference_number' => [
                'nullable',
                'string',
                'max:150',
                Rule::requiredIf(fn () => $request->input('payment_method') !== 'Tunai'),
            ],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'local_id' => ['nullable', 'string', 'max:100'],
            'device_identifier' => ['nullable', 'string', 'max:100'],
            'table_session_id' => ['nullable', 'integer'],
        ]);

        $tenantId = (int) $request->user()->tenant_id;
        abort_unless((int) $validated['outlet_id'] === $tenantId, 403, 'Outlet tidak termasuk tenant ini.');

        if (! empty($validated['employee_id'])) {
            abort_unless(
                DB::table('employees')
                    ->where('id', $validated['employee_id'])
                    ->where('tenant_id', $tenantId)
                    ->where('is_active', true)
                    ->exists(),
                422,
                'Karyawan tidak terdaftar pada outlet ini.'
            );
        }

        if (! empty($validated['local_id'])) {
            $existing = DB::table('transactions')
                ->where('tenant_id', $tenantId)
                ->where('local_id', $validated['local_id'])
                ->first();

            if ($existing) {
                return response()->json([
                    'success' => true,
                    'message' => 'Transaksi sudah tersinkronisasi.',
                    'data' => $existing,
                ]);
            }
        }

        $transaction = DB::transaction(function () use ($validated, $tenantId, $request) {
            $tableSession = $this->tableSessionForSale(
                $validated['table_session_id'] ?? null,
                $tenantId,
                (int) $validated['outlet_id']
            );
            $pricedItems = [];
            $subtotal = 0.0;
            $requestedQuantities = [];

            foreach ($validated['items'] as $item) {
                $product = DB::table('products')
                    ->where('id', $item['product_id'])
                    ->where('tenant_id', $tenantId)
                    ->where('is_active', true)
                    ->lockForUpdate()
                    ->first();

                if (! $product) {
                    throw ValidationException::withMessages([
                        'items' => 'Produk tidak ditemukan atau tidak aktif.',
                    ]);
                }

                $alreadyRequested = $requestedQuantities[$product->id] ?? 0;
                if ($product->stock - $alreadyRequested < $item['quantity']) {
                    throw ValidationException::withMessages([
                        'items' => "Stok {$product->name} tidak mencukupi.",
                    ]);
                }
                $requestedQuantities[$product->id] = $alreadyRequested + $item['quantity'];

                $unitPrice = (float) $product->selling_price;
                $lineSubtotal = $unitPrice * $item['quantity'];
                $subtotal += $lineSubtotal;
                $pricedItems[] = [
                    'product' => $product,
                    'quantity' => $item['quantity'],
                    'unit_price' => $unitPrice,
                    'subtotal' => $lineSubtotal,
                    'note' => $item['note'] ?? null,
                ];
            }

            $discount = (float) ($validated['discount_amount'] ?? 0);
            $total = max(0, $subtotal - $discount);
            $paidAmount = (float) $validated['paid_amount'];
            if ($paidAmount < $total) {
                throw ValidationException::withMessages([
                    'paid_amount' => 'Jumlah pembayaran kurang dari total transaksi.',
                ]);
            }

            $invoice = 'INV-'.now()->format('YmdHis').'-'.Str::upper(Str::random(4));
            $transactionData = [
                'tenant_id' => $tenantId,
                'cashier_id' => $request->user()->id,
                'employee_id' => $validated['employee_id'] ?? null,
                'invoice_number' => $invoice,
                'local_id' => $validated['local_id'] ?? null,
                'device_identifier' => $validated['device_identifier'] ?? null,
                'reference_number' => $validated['reference_number'] ?? null,
                'subtotal' => $subtotal,
                'discount' => $discount,
                'tax' => 0,
                'service_fee' => 0,
                'total' => $total,
                'paid_amount' => $paidAmount,
                'change_amount' => $paidAmount - $total,
                'payment_method' => $validated['payment_method'],
                'status' => 'completed',
                'created_at' => now(),
                'updated_at' => now(),
            ];
            if (Schema::hasColumn('transactions', 'table_session_id')) {
                $transactionData['table_session_id'] = $tableSession?->id;
            }
            $transactionId = DB::table('transactions')->insertGetId($transactionData);

            foreach ($pricedItems as $item) {
                $product = $item['product'];
                $itemData = [
                    'transaction_id' => $transactionId,
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'subtotal' => $item['subtotal'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
                if (Schema::hasColumn('transaction_items', 'note')) {
                    $itemData['note'] = $item['note'];
                }
                DB::table('transaction_items')->insert($itemData);

                DB::table('products')
                    ->where('id', $product->id)
                    ->decrement('stock', $item['quantity']);
            }

            if ($tableSession) {
                DB::table('table_sessions')->where('id', $tableSession->id)->update([
                    'total_amount' => (float) $tableSession->total_amount + $total,
                    'updated_at' => now(),
                ]);
            }

            return DB::table('transactions')->where('id', $transactionId)->first();
        });

        return response()->json([
            'success' => true,
            'message' => 'Transaksi berhasil disimpan.',
            'data' => $transaction,
        ], 201);
    }

    private function tableSessionForSale(?int $sessionId, int $tenantId, int $outletId): ?object
    {
        if ($sessionId === null) {
            return null;
        }

        $session = DB::table('table_sessions')
            ->join('dining_tables', 'dining_tables.id', '=', 'table_sessions.dining_table_id')
            ->where('table_sessions.id', $sessionId)
            ->where('table_sessions.tenant_id', $tenantId)
            ->where(function ($query) use ($outletId) {
                $query->whereNull('dining_tables.outlet_id')
                    ->orWhere('dining_tables.outlet_id', $outletId);
            })
            ->lockForUpdate()
            ->first(['table_sessions.*']);
        abort_if(! $session, 422, 'Sesi meja tidak valid untuk outlet ini.');

        return $session;
    }
}
