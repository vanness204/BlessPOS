<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SaleController extends Controller
{
    public function index(Request $request): JsonResponse
    {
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
        $validated = $request->validate([
            'outlet_id' => ['required', 'integer', 'exists:outlets,id'],
            'employee_id' => ['nullable', 'integer', 'exists:employees,id'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.variant_id' => ['nullable', 'integer', 'exists:product_variants,id'],
            'items.*.quantity' => ['required', 'numeric', 'min:0.0001'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
            'payment_method' => ['required', 'string', 'max:50'],
            'paid_amount' => ['required', 'numeric', 'min:0'],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'local_id' => ['nullable', 'string', 'max:100'],
            'device_identifier' => ['nullable', 'string', 'max:100'],
        ]);

        $tenantId = $request->user()->tenant_id;
        $outlet = DB::table('outlets')->where('id', $validated['outlet_id'])->where('tenant_id', $tenantId)->first();
        abort_if(!$outlet, 403, 'Outlet tidak termasuk tenant ini.');

        if (!empty($validated['local_id'])) {
            $existing = DB::table('sales')->where('tenant_id', $tenantId)->where('local_id', $validated['local_id'])->first();
            if ($existing) {
                return response()->json(['success' => true, 'message' => 'Transaksi sudah tersinkronisasi.', 'data' => $existing]);
            }
        }

        $subtotal = 0;
        foreach ($validated['items'] as $item) {
            $subtotal += (float) $item['unit_price'] * (float) $item['quantity'];
        }

        $discount = (float) ($validated['discount_amount'] ?? 0);
        $grandTotal = max(0, $subtotal - $discount);
        $paidAmount = (float) $validated['paid_amount'];
        if ($paidAmount < $grandTotal) {
            throw ValidationException::withMessages(['paid_amount' => 'Jumlah pembayaran kurang dari total transaksi.']);
        }

        $sale = DB::transaction(function () use ($validated, $tenantId, $subtotal, $discount, $grandTotal, $paidAmount, $request) {
            $invoice = 'INV-' . now()->format('YmdHis') . '-' . Str::upper(Str::random(4));
            $saleId = DB::table('sales')->insertGetId([
                'tenant_id' => $tenantId,
                'outlet_id' => $validated['outlet_id'],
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
                'item_count' => count($validated['items']),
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

            foreach ($validated['items'] as $item) {
                $product = DB::table('products')->where('tenant_id', $tenantId)->where('id', $item['product_id'])->first();
                $variantName = null;
                if (!empty($item['variant_id'])) {
                    $variantName = DB::table('product_variants')->where('tenant_id', $tenantId)->where('id', $item['variant_id'])->value('name');
                }
                $quantity = (float) $item['quantity'];
                $unitPrice = (float) $item['unit_price'];

                DB::table('sale_items')->insert([
                    'tenant_id' => $tenantId,
                    'sale_id' => $saleId,
                    'product_id' => $item['product_id'],
                    'product_variant_id' => $item['variant_id'] ?? null,
                    'product_name' => $product?->name ?? 'Produk',
                    'variant_name' => $variantName,
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'unit_cost' => 0,
                    'discount_amount' => 0,
                    'tax_amount' => 0,
                    'subtotal' => $quantity * $unitPrice,
                    'total' => $quantity * $unitPrice,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            DB::table('sale_payments')->insert([
                'tenant_id' => $tenantId,
                'sale_id' => $saleId,
                'payment_method_name' => $validated['payment_method'],
                'payment_type' => strtolower($validated['payment_method']) === 'tunai' ? 'cash' : 'digital',
                'amount' => $grandTotal,
                'status' => 'completed',
                'paid_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return DB::table('sales')->where('id', $saleId)->first();
        });

        return response()->json([
            'success' => true,
            'message' => 'Transaksi berhasil disimpan.',
            'data' => $sale,
        ], 201);
    }
}
