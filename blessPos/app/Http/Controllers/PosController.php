<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Tenant;
use App\Models\Transaction;
use App\Models\TransactionItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PosController extends Controller
{
    private function tenantIds(): array
    {
        $user = auth()->user();
        if (in_array($user->role?->slug, ['tenant-owner', 'tenant-supervisor'], true)) {
            return $user->tenant_id ? [(int) $user->tenant_id] : [];
        }
        if (in_array($user->role?->slug, ['bless-pos-super-admin', 'foodcourt-owner-admin'], true)) {
            return Tenant::pluck('id')->all();
        }
        if ($user->foodcourt_id) {
            return Tenant::where('foodcourt_id', $user->foodcourt_id)->pluck('id')->all();
        }
        if ($user->tenant_id) {
            return [(int) $user->tenant_id];
        }

        return Tenant::pluck('id')->all();
    }

    public function index(): View
    {
        $tenantIds = $this->tenantIds();
        $products = Product::whereIn('tenant_id', $tenantIds)
            ->where('is_active', true)
            ->where('stock', '>', 0)
            ->with('category')
            ->latest()
            ->get();
        $customers = DB::table('customers')
            ->whereIn('tenant_id', $tenantIds)
            ->where('is_active', true)
            ->whereNull('deleted_at')
            ->orderBy('name')
            ->get(['id', 'tenant_id', 'name', 'points_balance']);
        $claimedVouchers = DB::table('voucher_claims')
            ->join('vouchers', 'vouchers.id', '=', 'voucher_claims.voucher_id')
            ->whereIn('voucher_claims.tenant_id', $tenantIds)
            ->whereNull('voucher_claims.used_at')
            ->where('vouchers.is_active', true)
            ->where(function ($query) {
                $query->whereNull('vouchers.starts_at')
                    ->orWhere('vouchers.starts_at', '<=', today()->toDateString());
            })
            ->where(function ($query) {
                $query->whereNull('vouchers.expires_at')
                    ->orWhere('vouchers.expires_at', '>=', today()->toDateString());
            })
            ->get([
                'voucher_claims.customer_id',
                'vouchers.code',
                'vouchers.discount_type',
                'vouchers.discount_value',
            ])
            ->groupBy('customer_id')
            ->map(fn ($vouchers) => $vouchers->map(fn ($voucher) => [
                'code' => $voucher->code,
                'discount_type' => $voucher->discount_type,
                'discount_value' => (float) $voucher->discount_value,
            ])->values()->all());
        $loyaltyPrograms = DB::table('loyalty_programs')
            ->whereIn('tenant_id', $tenantIds)
            ->where('is_active', true)
            ->orderBy('id')
            ->get()
            ->groupBy('tenant_id')
            ->map(fn ($programs) => $programs->last());
        $customers->transform(function ($customer) use ($loyaltyPrograms, $claimedVouchers) {
            $program = $loyaltyPrograms->get($customer->tenant_id);
            $customer->reward_points = $program?->reward_points ?? 0;
            $customer->reward_amount = $program?->reward_amount ?? 0;
            $customer->claimed_vouchers = $claimedVouchers->get($customer->id, []);

            return $customer;
        });

        return view('pos.index', compact('products', 'customers'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'payment_method' => ['required', 'in:cash,qris,card'],
            'paid_amount' => ['nullable', 'required_unless:payment_method,qris', 'numeric', 'min:0'],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'customer_id' => ['nullable', 'integer'],
            'redeem_points' => ['nullable', 'integer', 'min:0'],
            'voucher_code' => ['nullable', 'alpha_dash', 'max:40'],
        ]);

        $tenantIds = $this->tenantIds();

        DB::transaction(function () use ($validated, $tenantIds, &$transaction) {
            $subtotal = 0;
            $items = [];

            foreach ($validated['items'] as $row) {
                $product = Product::whereIn('tenant_id', $tenantIds)->lockForUpdate()->findOrFail($row['product_id']);
                if ($product->stock < $row['quantity']) {
                    throw ValidationException::withMessages([
                        'items' => "Stok {$product->name} tidak mencukupi.",
                    ]);
                }

                $lineSubtotal = $product->selling_price * $row['quantity'];
                $subtotal += $lineSubtotal;
                $items[] = [$product, $row['quantity'], $lineSubtotal];
            }

            $manualDiscount = (float) ($validated['discount'] ?? 0);
            $saleAmount = max(0, $subtotal - $manualDiscount);
            $customerId = $validated['customer_id'] ?? null;
            $customer = null;
            $redeemedPoints = (int) ($validated['redeem_points'] ?? 0);
            $loyaltyProgram = null;
            $rewardDiscount = 0;
            $voucher = null;
            $voucherClaim = null;
            $voucherDiscount = 0;
            $tenantId = auth()->user()->tenant_id ?: $items[0][0]->tenant_id;

            foreach ($items as [$product]) {
                if ((int) $product->tenant_id !== (int) $tenantId) {
                    throw ValidationException::withMessages([
                        'items' => 'Satu transaksi hanya dapat berisi produk dari satu tenant.',
                    ]);
                }
            }

            if ($customerId !== null) {
                $customer = DB::table('customers')
                    ->where('id', $customerId)
                    ->where('tenant_id', $tenantId)
                    ->where('is_active', true)
                    ->whereNull('deleted_at')
                    ->lockForUpdate()
                    ->first(['id', 'points_balance']);
                abort_unless($customer, 404, 'Pelanggan tidak ditemukan.');
                $loyaltyProgram = DB::table('loyalty_programs')
                    ->where('tenant_id', $tenantId)
                    ->where('is_active', true)
                    ->latest('id')
                    ->first();
            }

            $voucherCode = Str::upper(trim($validated['voucher_code'] ?? ''));
            if ($voucherCode !== '') {
                if (! $customer) {
                    throw ValidationException::withMessages([
                        'customer_id' => 'Pilih pelanggan untuk menggunakan voucher.',
                    ]);
                }
                $voucher = DB::table('vouchers')
                    ->where('tenant_id', $tenantId)
                    ->where('code', $voucherCode)
                    ->where('is_active', true)
                    ->lockForUpdate()
                    ->first();
                abort_unless($voucher, 422, 'Voucher tidak ditemukan atau tidak aktif.');
                abort_unless(
                    (! $voucher->starts_at || $voucher->starts_at <= today()->toDateString())
                        && (! $voucher->expires_at || $voucher->expires_at >= today()->toDateString()),
                    422,
                    'Voucher belum aktif atau sudah kedaluwarsa.'
                );
                $voucherClaim = DB::table('voucher_claims')
                    ->where('tenant_id', $tenantId)
                    ->where('voucher_id', $voucher->id)
                    ->where('customer_id', $customer->id)
                    ->whereNull('used_at')
                    ->lockForUpdate()
                    ->first();
                abort_unless($voucherClaim, 422, 'Pelanggan belum mengklaim voucher ini atau voucher sudah dipakai.');
                if ($voucher->usage_limit !== null) {
                    $usedCount = DB::table('voucher_claims')
                        ->where('voucher_id', $voucher->id)
                        ->whereNotNull('used_at')
                        ->count();
                    abort_if($usedCount >= $voucher->usage_limit, 422, 'Batas penggunaan voucher sudah tercapai.');
                }
                $discountBase = max(0, $subtotal - $manualDiscount);
                $voucherDiscount = $voucher->discount_type === 'percentage'
                    ? (int) floor($discountBase * (float) $voucher->discount_value / 100)
                    : min($discountBase, (float) $voucher->discount_value);
            }
            $saleAmount = max(0, $saleAmount - $voucherDiscount);

            if ($redeemedPoints > 0) {
                if (! $customer) {
                    throw ValidationException::withMessages([
                        'customer_id' => 'Pilih pelanggan untuk menukarkan poin.',
                    ]);
                }
                abort_unless($loyaltyProgram, 422, 'Program loyalitas aktif tidak tersedia.');
                abort_if(
                    $redeemedPoints % $loyaltyProgram->reward_points !== 0
                        || $redeemedPoints > $customer->points_balance,
                    422,
                    'Jumlah poin tidak valid atau saldo poin tidak mencukupi.'
                );
                $rewardDiscount = (int) ($redeemedPoints / $loyaltyProgram->reward_points)
                    * $loyaltyProgram->reward_amount;
                abort_if($rewardDiscount > $saleAmount, 422, 'Diskon poin melebihi nilai belanja.');
            }

            $discount = $manualDiscount + $voucherDiscount + $rewardDiscount;
            $total = max(0, $subtotal - $discount);
            $paid = $validated['payment_method'] === 'qris'
                ? $total
                : (float) $validated['paid_amount'];
            if ($paid < $total) {
                throw ValidationException::withMessages([
                    'paid_amount' => 'Jumlah pembayaran kurang dari total transaksi.',
                ]);
            }

            $transaction = Transaction::create([
                'tenant_id' => $tenantId,
                'cashier_id' => auth()->id(),
                'customer_id' => $customer?->id,
                'voucher_id' => $voucher?->id,
                'voucher_claim_id' => $voucherClaim?->id,
                'invoice_number' => 'INV-'.now()->format('YmdHis').'-'.str_pad((string) random_int(1, 999), 3, '0', STR_PAD_LEFT),
                'subtotal' => $subtotal,
                'discount' => $discount,
                'tax' => 0,
                'service_fee' => 0,
                'total' => $total,
                'paid_amount' => $paid,
                'change_amount' => $paid - $total,
                'payment_method' => $validated['payment_method'],
                'status' => 'completed',
            ]);

            foreach ($items as [$product, $quantity, $lineSubtotal]) {
                TransactionItem::create([
                    'transaction_id' => $transaction->id,
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'quantity' => $quantity,
                    'unit_price' => $product->selling_price,
                    'subtotal' => $lineSubtotal,
                ]);
                $product->decrement('stock', $quantity);
                $this->consumeTrackedBatchStock((int) $product->tenant_id, (int) $product->id, $quantity);
            }

            if ($voucherClaim) {
                DB::table('voucher_claims')->where('id', $voucherClaim->id)->update([
                    'used_transaction_id' => $transaction->id,
                    'used_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            if ($customer) {
                $earnedPoints = $loyaltyProgram
                    ? (int) floor($saleAmount / $loyaltyProgram->spend_amount) * $loyaltyProgram->points_earned
                    : 0;
                $newBalance = (int) $customer->points_balance - $redeemedPoints + $earnedPoints;
                DB::table('customers')->where('id', $customer->id)->update([
                    'points_balance' => $newBalance,
                    'updated_at' => now(),
                ]);
                if ($redeemedPoints > 0) {
                    DB::table('loyalty_point_transactions')->insert([
                        'tenant_id' => $tenantId,
                        'customer_id' => $customer->id,
                        'transaction_id' => $transaction->id,
                        'type' => 'redeemed',
                        'points' => $redeemedPoints,
                        'created_at' => now(),
                    ]);
                }
                if ($earnedPoints > 0) {
                    DB::table('loyalty_point_transactions')->insert([
                        'tenant_id' => $tenantId,
                        'customer_id' => $customer->id,
                        'transaction_id' => $transaction->id,
                        'type' => 'earned',
                        'points' => $earnedPoints,
                        'created_at' => now(),
                    ]);
                }
            }
        });

        return redirect()->route('transactions.index')->with('success', 'Transaksi berhasil disimpan.');
    }

    public function history(): View
    {
        $transactions = Transaction::whereIn('tenant_id', $this->tenantIds())
            ->where('payment_method', '<>', 'mixed')
            ->with(['items', 'cashier'])
            ->latest()
            ->paginate(15);

        return view('pos.history', compact('transactions'));
    }

    private function consumeTrackedBatchStock(int $tenantId, int $productId, int $quantity): void
    {
        $remaining = $quantity;
        $batches = DB::table('product_batches')
            ->where('tenant_id', $tenantId)
            ->where('product_id', $productId)
            ->where('quantity_available', '>', 0)
            ->orderByRaw('expiry_date IS NULL')
            ->orderBy('expiry_date')
            ->orderBy('id')
            ->lockForUpdate()
            ->get(['id', 'quantity_available']);

        foreach ($batches as $batch) {
            if ($remaining === 0) {
                break;
            }

            $deducted = min($remaining, (int) $batch->quantity_available);
            DB::table('product_batches')->where('id', $batch->id)->update([
                'quantity_available' => $batch->quantity_available - $deducted,
                'updated_at' => now(),
            ]);
            $remaining -= $deducted;
        }
    }

    public function show(int $transaction): View
    {
        $transaction = Transaction::whereIn('tenant_id', $this->tenantIds())
            ->with(['items', 'cashier'])
            ->findOrFail($transaction);

        $customer = $transaction->customer_id
            ? DB::table('customers')->where('id', $transaction->customer_id)->value('name')
            : null;

        return view('pos.print', compact('transaction', 'customer'));
    }
}
