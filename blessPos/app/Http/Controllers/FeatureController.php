<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\SubscriptionPlan;
use App\Models\Tenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class FeatureController extends Controller
{
    private function tenantIds(): array
    {
        $user = auth()->user();
        if ($user->tenant_id) return [$user->tenant_id];
        if ($user->foodcourt_id) {
            return Tenant::where('foodcourt_id', $user->foodcourt_id)->pluck('id')->all();
        }
        return Tenant::pluck('id')->all();
    }

    public function master(): View
    {
        $categories = Category::whereIn('tenant_id', $this->tenantIds())->withCount('products')->latest()->paginate(12);
        return view('features.master', compact('categories'));
    }

    public function inventory(): View
    {
        $products = Product::whereIn('tenant_id', $this->tenantIds())->with('category')->latest()->paginate(15);
        return view('features.inventory', compact('products'));
    }

    public function purchases(): View
    {
        $tenantId = $this->currentTenantId();
        $tenantIds = $this->tenantIds();
        $suppliers = DB::table('suppliers')
            ->where('tenant_id', $tenantId)
            ->orderBy('name')
            ->get(['id', 'name']);
        $warehouses = DB::table('warehouses')
            ->where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->whereNull('deleted_at')
            ->orderBy('name')
            ->get(['id', 'code', 'name', 'is_default']);
        $products = DB::table('products')
            ->where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'sku', 'cost_price', 'stock']);
        $purchases = DB::table('purchases')
            ->join('suppliers', 'suppliers.id', '=', 'purchases.supplier_id')
            ->whereIn('purchases.tenant_id', $tenantIds)
            ->orderByDesc('purchases.purchase_date')
            ->select([
                'purchases.id',
                'purchases.tenant_id',
                'purchases.purchase_number',
                'purchases.purchase_date',
                'purchases.status',
                'purchases.total_amount',
                'suppliers.name as supplier_name',
            ])
            ->paginate(15);
        $tenantName = Tenant::whereKey($tenantId)->value('name');

        return view('features.purchases', compact(
            'purchases',
            'products',
            'suppliers',
            'tenantId',
            'tenantName',
            'warehouses'
        ));
    }

    public function storeWarehouse(Request $request): RedirectResponse
    {
        $tenantId = $this->currentTenantId();
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50'],
            'name' => ['required', 'string', 'max:150'],
            'address' => ['nullable', 'string', 'max:2000'],
            'is_default' => ['nullable', 'boolean'],
        ]);
        if (DB::table('warehouses')
            ->where('tenant_id', $tenantId)
            ->where('code', $validated['code'])
            ->exists()) {
            return back()->withInput()->withErrors(['code' => 'Kode gudang sudah digunakan tenant ini.']);
        }

        DB::transaction(function () use ($validated, $tenantId) {
            $isDefault = (bool) ($validated['is_default'] ?? false);
            if ($isDefault) {
                DB::table('warehouses')->where('tenant_id', $tenantId)->update([
                    'is_default' => false,
                    'updated_at' => now(),
                ]);
            }
            DB::table('warehouses')->insert([
                'tenant_id' => $tenantId,
                'code' => $validated['code'],
                'name' => $validated['name'],
                'address' => $validated['address'] ?? null,
                'is_default' => $isDefault,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        return back()->with('success', 'Gudang berhasil ditambahkan.');
    }

    public function storePurchase(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'supplier_id' => ['required', 'integer'],
            'warehouse_id' => ['required', 'integer'],
            'product_id' => ['required', 'integer'],
            'quantity' => ['required', 'integer', 'min:1'],
            'unit_cost' => ['required', 'numeric', 'min:0'],
            'purchase_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
        $tenantId = $this->currentTenantId();
        $supplier = DB::table('suppliers')
            ->where('id', $validated['supplier_id'])
            ->where('tenant_id', $tenantId)
            ->first(['id']);
        $warehouse = DB::table('warehouses')
            ->where('id', $validated['warehouse_id'])
            ->where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->whereNull('deleted_at')
            ->first(['id']);
        $product = DB::table('products')
            ->where('id', $validated['product_id'])
            ->where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->first(['id', 'name']);
        abort_unless($supplier && $warehouse && $product, 404, 'Supplier, gudang, atau produk tidak ditemukan.');

        DB::transaction(function () use ($validated, $tenantId, $product) {
            $number = 'PO-'.now()->format('YmdHis').'-'.Str::upper(Str::random(4));
            $total = (int) $validated['quantity'] * (float) $validated['unit_cost'];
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
            DB::table('purchase_items')->insert([
                'purchase_id' => $purchaseId,
                'product_id' => $product->id,
                'product_name' => $product->name,
                'quantity_ordered' => $validated['quantity'],
                'quantity_received' => 0,
                'unit_cost' => $validated['unit_cost'],
                'subtotal' => $total,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        return back()->with('success', 'Pembelian berhasil dicatat.');
    }

    public function receivePurchase(Request $request, int $purchase): RedirectResponse
    {
        $tenantId = $this->currentTenantId();
        DB::transaction(function () use ($tenantId, $purchase) {
            $purchaseRow = DB::table('purchases')
                ->where('id', $purchase)
                ->where('tenant_id', $tenantId)
                ->lockForUpdate()
                ->first();
            abort_unless($purchaseRow, 404, 'Pembelian tidak ditemukan.');
            abort_if(
                in_array($purchaseRow->status, ['received', 'cancelled'], true),
                422,
                'Pembelian tidak dapat diterima lagi.'
            );
            $items = DB::table('purchase_items')
                ->where('purchase_id', $purchase)
                ->lockForUpdate()
                ->get();
            abort_if($items->isEmpty(), 422, 'Pembelian tidak memiliki item.');

            foreach ($items as $item) {
                $remaining = $item->quantity_ordered - $item->quantity_received;
                if ($remaining <= 0) {
                    continue;
                }
                $product = DB::table('products')
                    ->where('id', $item->product_id)
                    ->where('tenant_id', $tenantId)
                    ->lockForUpdate()
                    ->first(['id', 'stock']);
                abort_unless($product, 404, 'Produk pembelian tidak ditemukan.');
                DB::table('products')->where('id', $product->id)->update([
                    'stock' => $product->stock + $remaining,
                    'updated_at' => now(),
                ]);
                DB::table('purchase_items')->where('id', $item->id)->update([
                    'quantity_received' => $item->quantity_ordered,
                    'updated_at' => now(),
                ]);
            }

            DB::table('purchases')->where('id', $purchase)->update([
                'status' => 'received',
                'updated_at' => now(),
            ]);
        });

        return back()->with('success', 'Barang diterima dan stok produk diperbarui.');
    }

    public function crm(): View
    {
        $tenantIds = $this->tenantIds();
        $customers = DB::table('customers')
            ->whereIn('tenant_id', $tenantIds)
            ->whereNull('deleted_at')
            ->orderBy('name')
            ->paginate(15);
        $tenants = Tenant::whereIn('id', $tenantIds)->orderBy('name')->get(['id', 'name']);

        return view('features.crm', compact('customers', 'tenants'));
    }

    public function storeCustomer(Request $request): RedirectResponse
    {
        $user = auth()->user();
        $tenantIds = $this->tenantIds();
        $validated = $request->validate([
            'tenant_id' => $user->tenant_id
                ? ['prohibited']
                : ['required', 'integer', \Illuminate\Validation\Rule::in($tenantIds)],
            'name' => ['required', 'string', 'max:180'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:2000'],
        ]);
        $tenantId = (int) ($user->tenant_id ?: $validated['tenant_id']);
        do {
            $code = 'CUS-'.Str::upper(Str::random(8));
        } while (DB::table('customers')->where('tenant_id', $tenantId)->where('code', $code)->exists());

        DB::table('customers')->insert([
            'tenant_id' => $tenantId,
            'code' => $code,
            'name' => $validated['name'],
            'phone' => $validated['phone'] ?? null,
            'email' => $validated['email'] ?? null,
            'address' => $validated['address'] ?? null,
            'opening_balance' => 0,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return back()->with('success', 'Pelanggan berhasil ditambahkan.');
    }

    public function updateCustomerStatus(Request $request, int $customer): RedirectResponse
    {
        $validated = $request->validate(['is_active' => ['required', 'boolean']]);
        $row = DB::table('customers')
            ->where('id', $customer)
            ->whereIn('tenant_id', $this->tenantIds())
            ->whereNull('deleted_at')
            ->first(['id']);
        abort_unless($row, 404, 'Pelanggan tidak ditemukan.');
        DB::table('customers')->where('id', $customer)->update([
            'is_active' => (bool) $validated['is_active'],
            'updated_at' => now(),
        ]);

        return back()->with(
            'success',
            $validated['is_active'] ? 'Pelanggan berhasil diaktifkan.' : 'Pelanggan dinonaktifkan.'
        );
    }

    public function reservations(): View
    {
        $reservations = DB::table('reservations')
            ->whereIn('tenant_id', $this->tenantIds())
            ->latest('reservation_at')
            ->paginate(15);

        return view('features.reservations', compact('reservations'));
    }

    public function storeReservation(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'customer_name' => ['required', 'string', 'max:180'],
            'customer_phone' => ['nullable', 'string', 'max:30'],
            'reservation_at' => ['required', 'date'],
            'guest_count' => ['required', 'integer', 'min:1', 'max:500'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
        $tenantId = $this->currentTenantId();
        $validated['tenant_id'] = $tenantId;
        $validated['reservation_at'] = \Illuminate\Support\Carbon::parse($validated['reservation_at'])->format('Y-m-d H:i:s');
        $validated['status'] = 'pending';
        $validated['created_at'] = now();
        $validated['updated_at'] = now();
        DB::table('reservations')->insert($validated);

        return back()->with('success', 'Reservasi berhasil ditambahkan.');
    }

    public function loyalty(): View
    {
        $programs = DB::table('loyalty_programs')
            ->whereIn('tenant_id', $this->tenantIds())
            ->latest()
            ->paginate(15);

        return view('features.loyalty', compact('programs'));
    }

    public function storeLoyaltyProgram(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'spend_amount' => ['required', 'integer', 'min:1'],
            'points_earned' => ['required', 'integer', 'min:1'],
            'reward_points' => ['required', 'integer', 'min:1'],
            'reward_amount' => ['required', 'integer', 'min:1'],
        ]);
        $validated['tenant_id'] = $this->currentTenantId();
        $validated['is_active'] = true;
        $validated['created_at'] = now();
        $validated['updated_at'] = now();
        DB::table('loyalty_programs')->insert($validated);

        return back()->with('success', 'Program loyalitas berhasil ditambahkan.');
    }

    public function giftCards(): View
    {
        $giftCards = DB::table('gift_cards')
            ->whereIn('tenant_id', $this->tenantIds())
            ->latest()
            ->paginate(15);

        return view('features.gift-cards', compact('giftCards'));
    }

    public function storeGiftCard(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'recipient_name' => ['nullable', 'string', 'max:180'],
            'initial_balance' => ['required', 'integer', 'min:1'],
            'expires_at' => ['nullable', 'date', 'after_or_equal:today'],
        ]);
        $tenantId = $this->currentTenantId();
        do {
            $code = 'GC-' . Str::upper(Str::random(10));
        } while (DB::table('gift_cards')->where('tenant_id', $tenantId)->where('code', $code)->exists());

        DB::table('gift_cards')->insert([
            'tenant_id' => $tenantId,
            'code' => $code,
            'recipient_name' => $validated['recipient_name'] ?? null,
            'initial_balance' => $validated['initial_balance'],
            'balance' => $validated['initial_balance'],
            'expires_at' => $validated['expires_at'] ?? null,
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return back()->with('success', 'Gift card berhasil diterbitkan.');
    }

    public function subscription(): View
    {
        $plans = SubscriptionPlan::where('is_active', true)
            ->orderBy('price')
            ->get();

        return view('features.subscription', compact('plans'));
    }

    public function subscriptionCheckout(Request $request): View
    {
        $plans = SubscriptionPlan::where('is_active', true);
        $planId = $request->query('plan');
        if ($planId === null) {
            $plan = $plans->orderBy('price')->firstOrFail();
        } else {
            $validated = $request->validate([
                'plan' => ['required', 'integer', 'min:1'],
            ]);
            $plan = $plans->findOrFail($validated['plan']);
        }

        return view('features.subscription-checkout', [
            'plan' => $plan,
        ]);
    }

    private function currentTenantId(): int
    {
        $tenantId = auth()->user()->tenant_id ?? ($this->tenantIds()[0] ?? null);
        abort_if(! $tenantId, 403, 'Tenant belum dipilih.');

        return (int) $tenantId;
    }
}
