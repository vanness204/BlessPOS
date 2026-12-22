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
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class FeatureController extends Controller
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
        if ($user->tenant_id) return [(int) $user->tenant_id];

        return Tenant::pluck('id')->all();
    }

    public function master(): View
    {
        $categories = Category::whereIn('tenant_id', $this->tenantIds())->withCount('products')->latest()->paginate(12);
        $categoryOptions = Category::whereIn('tenant_id', $this->tenantIds())
            ->where('is_active', true)
            ->whereNull('parent_id')
            ->orderBy('name')
            ->get();
        return view('features.master', compact('categories', 'categoryOptions'));
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $tenantId = $this->currentTenantId();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'parent_id' => ['nullable', 'integer'],
        ]);
        if (! empty($data['parent_id'])) {
            abort_unless(
                Category::where('id', $data['parent_id'])
                    ->where('tenant_id', $tenantId)
                    ->whereNull('parent_id')
                    ->exists(),
                422,
                'Kategori induk tidak valid.'
            );
        }
        $slug = Str::slug($data['name']);
        validator(['slug' => $slug], [
            'slug' => ['required', Rule::unique('categories', 'slug')->where('tenant_id', $tenantId)],
        ])->validate();

        Category::create([
            'tenant_id' => $tenantId,
            'parent_id' => $data['parent_id'] ?? null,
            'name' => $data['name'],
            'slug' => $slug,
            'is_active' => true,
        ]);

        return back()->with('success', 'Kategori berhasil ditambahkan.');
    }

    public function updateCategory(Request $request, Category $category): RedirectResponse
    {
        abort_unless(in_array((int) $category->tenant_id, array_map('intval', $this->tenantIds()), true), 404);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'parent_id' => ['nullable', 'integer'],
        ]);
        if (! empty($data['parent_id'])) {
            abort_unless(
                (int) $data['parent_id'] !== (int) $category->id &&
                Category::where('id', $data['parent_id'])
                    ->where('tenant_id', $category->tenant_id)
                    ->whereNull('parent_id')
                    ->exists(),
                422,
                'Kategori induk tidak valid.'
            );
        }
        $slug = Str::slug($data['name']);
        validator(['slug' => $slug], [
            'slug' => [
                'required',
                Rule::unique('categories', 'slug')->where('tenant_id', $category->tenant_id)->ignore($category->id),
            ],
        ])->validate();

        $category->update([
            'name' => $data['name'],
            'slug' => $slug,
            'parent_id' => $data['parent_id'] ?? null,
        ]);

        return back()->with('success', 'Kategori berhasil diperbarui.');
    }

    public function destroyCategory(Category $category): RedirectResponse
    {
        abort_unless(in_array((int) $category->tenant_id, array_map('intval', $this->tenantIds()), true), 404);
        abort_if($category->products()->exists(), 422, 'Kategori yang masih digunakan produk tidak dapat dihapus.');
        abort_if(
            Category::where('parent_id', $category->id)->exists(),
            422,
            'Kategori induk yang masih memiliki submenu tidak dapat dihapus.'
        );
        $category->delete();

        return back()->with('success', 'Kategori berhasil dihapus.');
    }

    public function inventory(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:all,low,out,sufficient'],
        ]);

        $tenantIds = $this->tenantIds();
        $baseQuery = Product::query()
            ->whereIn('tenant_id', $tenantIds)
            ->active();

        $lowStockCount = (clone $baseQuery)->lowStock()->count();
        $outOfStockCount = (clone $baseQuery)->outOfStock()->count();
        $sufficientStockCount = (clone $baseQuery)
            ->where(function ($query) {
                $query->where('minimum_stock', '<=', 0)
                    ->orWhereColumn('stock', '>', 'minimum_stock');
            })
            ->where('stock', '>', 0)
            ->count();

        $query = (clone $baseQuery)->with('category');

        if (! empty($filters['q'])) {
            $term = trim($filters['q']);
            $query->where(function ($builder) use ($term) {
                $builder->where('name', 'like', '%'.$term.'%')
                    ->orWhere('sku', 'like', '%'.$term.'%')
                    ->orWhere('barcode', 'like', '%'.$term.'%');
            });
        }

        match ($filters['status'] ?? 'all') {
            'low' => $query->lowStock(),
            'out' => $query->outOfStock(),
            'sufficient' => $query
                ->where('stock', '>', 0)
                ->where(function ($builder) {
                    $builder->where('minimum_stock', '<=', 0)
                        ->orWhereColumn('stock', '>', 'minimum_stock');
                }),
            default => null,
        };

        $products = $query
            ->orderByRaw('CASE WHEN stock <= 0 THEN 0 WHEN minimum_stock > 0 AND stock <= minimum_stock THEN 1 ELSE 2 END')
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();
        $productBatches = DB::table('product_batches')
            ->whereIn('tenant_id', $tenantIds)
            ->whereIn('product_id', $products->getCollection()->pluck('id'))
            ->where('quantity_available', '>', 0)
            ->orderBy('expiry_date')
            ->get()
            ->groupBy('product_id');

        return view('features.inventory', [
            'products' => $products,
            'productBatches' => $productBatches,
            'lowStockCount' => $lowStockCount,
            'outOfStockCount' => $outOfStockCount,
            'sufficientStockCount' => $sufficientStockCount,
            'filters' => $filters,
        ]);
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
                'purchases.payment_status',
                'purchases.total_amount',
                'suppliers.name as supplier_name',
            ])
            ->paginate(15);
        $purchaseItems = DB::table('purchase_items')
            ->whereIn('purchase_id', $purchases->getCollection()->pluck('id'))
            ->orderBy('id')
            ->get()
            ->groupBy('purchase_id');
        $tenantName = Tenant::whereKey($tenantId)->value('name');

        return view('features.purchases', compact(
            'purchases',
            'purchaseItems',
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
        $validated = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*' => ['required', 'integer', 'min:0'],
            'expiry_dates' => ['nullable', 'array'],
            'expiry_dates.*' => ['nullable', 'date'],
        ]);
        DB::transaction(function () use ($tenantId, $purchase, $validated) {
            $purchaseRow = DB::table('purchases')
                ->where('id', $purchase)
                ->where('tenant_id', $tenantId)
                ->lockForUpdate()
                ->first();
            abort_unless($purchaseRow, 404, 'Pembelian tidak ditemukan.');
            abort_unless(
                $purchaseRow->status === 'ordered' && $purchaseRow->payment_status === 'paid',
                422,
                'Pembelian harus dibayar sebelum barang dapat diterima.'
            );
            $items = DB::table('purchase_items')
                ->where('purchase_id', $purchase)
                ->lockForUpdate()
                ->get();
            abort_if($items->isEmpty(), 422, 'Pembelian tidak memiliki item.');

            $acceptedItems = 0;
            foreach ($items as $item) {
                $quantity = $validated['items'][$item->id] ?? 0;
                abort_if(
                    $quantity > $item->quantity_ordered,
                    422,
                    'Jumlah barang diterima melebihi jumlah pesanan.'
                );
                $acceptedItems += $quantity;
                DB::table('purchase_items')->where('id', $item->id)->update([
                    'quantity_received' => $quantity,
                    'expiry_date' => $validated['expiry_dates'][$item->id] ?? null,
                    'updated_at' => now(),
                ]);
                if ($quantity === 0) {
                    continue;
                }

                $product = DB::table('products')
                    ->where('id', $item->product_id)
                    ->where('tenant_id', $tenantId)
                    ->lockForUpdate()
                    ->first(['id', 'stock']);
                abort_unless($product, 404, 'Produk pembelian tidak ditemukan.');
                DB::table('products')->where('id', $product->id)->update([
                    'stock' => $product->stock + $quantity,
                    'updated_at' => now(),
                ]);
                DB::table('product_batches')->insert([
                    'tenant_id' => $tenantId,
                    'product_id' => $product->id,
                    'purchase_id' => $purchase,
                    'purchase_item_id' => $item->id,
                    'expiry_date' => $validated['expiry_dates'][$item->id] ?? null,
                    'quantity_received' => $quantity,
                    'quantity_available' => $quantity,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
            abort_if($acceptedItems === 0, 422, 'Minimal satu barang harus lolos pemeriksaan.');

            DB::table('purchases')->where('id', $purchase)->update([
                'status' => 'paid',
                'inspected_at' => now(),
                'updated_at' => now(),
            ]);
        });

        return back()->with('success', 'Barang berhasil diterima dan stok telah diperbarui.');
    }

    public function payPurchase(int $purchase): RedirectResponse
    {
        $tenantId = $this->currentTenantId();
        $completedLegacyPurchase = DB::transaction(function () use ($tenantId, $purchase) {
            $purchaseRow = DB::table('purchases')
                ->where('id', $purchase)
                ->where('tenant_id', $tenantId)
                ->lockForUpdate()
                ->first();
            abort_unless($purchaseRow, 404, 'Pembelian tidak ditemukan.');
            if ($purchaseRow->status === 'ordered' && $purchaseRow->payment_status === 'unpaid') {
                DB::table('purchases')->where('id', $purchase)->update([
                    'payment_status' => 'paid',
                    'paid_at' => now(),
                    'updated_at' => now(),
                ]);

                return false;
            }
            abort_unless(
                $purchaseRow->status === 'received' && $purchaseRow->payment_status === 'unpaid',
                422,
                'Pembelian sudah dibayar atau belum siap untuk dibayar.'
            );

            $items = DB::table('purchase_items')
                ->where('purchase_id', $purchase)
                ->where('quantity_received', '>', 0)
                ->lockForUpdate()
                ->get();
            abort_if($items->isEmpty(), 422, 'Tidak ada barang yang lolos pemeriksaan.');

            foreach ($items as $item) {
                $product = DB::table('products')
                    ->where('id', $item->product_id)
                    ->where('tenant_id', $tenantId)
                    ->lockForUpdate()
                    ->first(['id', 'stock']);
                abort_unless($product, 404, 'Produk pembelian tidak ditemukan.');
                DB::table('products')->where('id', $product->id)->update([
                    'stock' => $product->stock + $item->quantity_received,
                    'updated_at' => now(),
                ]);
                DB::table('product_batches')->insert([
                    'tenant_id' => $tenantId,
                    'product_id' => $product->id,
                    'purchase_id' => $purchase,
                    'purchase_item_id' => $item->id,
                    'expiry_date' => $item->expiry_date,
                    'quantity_received' => $item->quantity_received,
                    'quantity_available' => $item->quantity_received,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            DB::table('purchases')->where('id', $purchase)->update([
                'status' => 'paid',
                'payment_status' => 'paid',
                'paid_at' => now(),
                'updated_at' => now(),
            ]);

            return true;
        });

        return back()->with(
            'success',
            $completedLegacyPurchase
                ? 'Pembayaran dikonfirmasi dan stok barang diperbarui.'
                : 'Pembayaran berhasil dicatat. Silakan periksa dan terima barang.'
        );
    }

    public function supplierReturns(): View
    {
        $tenantId = $this->currentTenantId();
        $tenantIds = $this->tenantIds();
        $suppliers = DB::table('suppliers')
            ->where('tenant_id', $tenantId)
            ->orderBy('name')
            ->get(['id', 'name']);
        $products = DB::table('products')
            ->where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'stock']);
        $batches = DB::table('product_batches')
            ->join('products', 'products.id', '=', 'product_batches.product_id')
            ->where('product_batches.tenant_id', $tenantId)
            ->where('product_batches.quantity_available', '>', 0)
            ->orderBy('products.name')
            ->orderBy('product_batches.expiry_date')
            ->get([
                'product_batches.id',
                'product_batches.product_id',
                'product_batches.expiry_date',
                'product_batches.quantity_available',
                'products.name as product_name',
            ]);
        $returns = DB::table('supplier_returns')
            ->join('suppliers', 'suppliers.id', '=', 'supplier_returns.supplier_id')
            ->whereIn('supplier_returns.tenant_id', $tenantIds)
            ->latest('supplier_returns.returned_at')
            ->select([
                'supplier_returns.id',
                'supplier_returns.return_number',
                'supplier_returns.returned_at',
                'supplier_returns.reason',
                'suppliers.name as supplier_name',
            ])
            ->paginate(15);
        $returnItems = DB::table('supplier_return_items')
            ->join('products', 'products.id', '=', 'supplier_return_items.product_id')
            ->whereIn('supplier_return_id', $returns->getCollection()->pluck('id'))
            ->get([
                'supplier_return_id',
                'products.name as product_name',
                'supplier_return_items.quantity',
                'supplier_return_items.expiry_date',
            ])
            ->groupBy('supplier_return_id');

        return view('features.supplier-returns', compact(
            'suppliers',
            'products',
            'batches',
            'returns',
            'returnItems'
        ));
    }

    public function storeSupplierReturn(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'supplier_id' => ['required', 'integer'],
            'stock_source' => ['required', 'string', 'max:80'],
            'quantity' => ['required', 'integer', 'min:1'],
            'returned_at' => ['required', 'date'],
            'expiry_date' => ['nullable', 'date'],
            'reason' => ['required', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
        $tenantId = $this->currentTenantId();
        abort_unless(
            DB::table('suppliers')->where('id', $validated['supplier_id'])->where('tenant_id', $tenantId)->exists(),
            404,
            'Supplier tidak ditemukan.'
        );
        [$sourceType, $sourceId] = array_pad(explode(':', $validated['stock_source'], 2), 2, null);
        abort_unless(
            in_array($sourceType, ['product', 'batch'], true)
                && ctype_digit((string) $sourceId),
            422,
            'Sumber stok tidak valid.'
        );

        DB::transaction(function () use ($validated, $tenantId, $sourceType, $sourceId) {
            $batch = null;
            if ($sourceType === 'batch') {
                $batch = DB::table('product_batches')
                    ->where('id', $sourceId)
                    ->where('tenant_id', $tenantId)
                    ->lockForUpdate()
                    ->first();
                abort_unless($batch, 404, 'Batch barang tidak ditemukan.');
                $productId = $batch->product_id;
            } else {
                $productId = (int) $sourceId;
            }

            $product = DB::table('products')
                ->where('id', $productId)
                ->where('tenant_id', $tenantId)
                ->lockForUpdate()
                ->first(['id', 'stock']);
            abort_unless($product, 404, 'Produk tidak ditemukan.');
            abort_if((int) $validated['quantity'] > (int) $product->stock, 422, 'Jumlah retur melebihi stok tersedia.');

            if ($batch) {
                abort_if(
                    (int) $validated['quantity'] > (int) $batch->quantity_available,
                    422,
                    'Jumlah retur melebihi stok batch tersedia.'
                );
                DB::table('product_batches')->where('id', $batch->id)->update([
                    'quantity_available' => $batch->quantity_available - $validated['quantity'],
                    'updated_at' => now(),
                ]);
                $expiryDate = $batch->expiry_date;
                $batchId = $batch->id;
            } else {
                $trackedStock = (int) DB::table('product_batches')
                    ->where('tenant_id', $tenantId)
                    ->where('product_id', $productId)
                    ->sum('quantity_available');
                $untrackedStock = max(0, (int) $product->stock - $trackedStock);
                abort_if(
                    (int) $validated['quantity'] > $untrackedStock,
                    422,
                    'Pilih batch barang yang sesuai untuk retur stok pembelian.'
                );
                $expiryDate = $validated['expiry_date'] ?? null;
                $batchId = null;
            }

            $returnId = DB::table('supplier_returns')->insertGetId([
                'tenant_id' => $tenantId,
                'supplier_id' => $validated['supplier_id'],
                'return_number' => 'RET-'.now()->format('YmdHis').'-'.Str::upper(Str::random(4)),
                'returned_at' => $validated['returned_at'],
                'reason' => $validated['reason'],
                'notes' => $validated['notes'] ?? null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            DB::table('supplier_return_items')->insert([
                'supplier_return_id' => $returnId,
                'product_id' => $productId,
                'product_batch_id' => $batchId,
                'quantity' => $validated['quantity'],
                'expiry_date' => $expiryDate,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            DB::table('products')->where('id', $productId)->update([
                'stock' => $product->stock - $validated['quantity'],
                'updated_at' => now(),
            ]);
        });

        return back()->with('success', 'Retur supplier disimpan dan stok diperbarui.');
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
        $isTenantOwner = in_array($user->role?->slug, ['tenant-owner', 'tenant-supervisor'], true);
        $tenantIds = $this->tenantIds();
        $validated = $request->validate([
            'tenant_id' => $isTenantOwner
                ? ['prohibited']
                : ['required', 'integer', \Illuminate\Validation\Rule::in($tenantIds)],
            'name' => ['required', 'string', 'max:180'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:2000'],
        ]);
        $tenantId = (int) ($isTenantOwner ? $user->tenant_id : $validated['tenant_id']);
        abort_if(! $tenantId, 403, 'Tenant belum dipilih.');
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

    public function updateReservationStatus(Request $request, int $reservation): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:confirmed,arrived,seated,completed,cancelled'],
        ]);
        $row = DB::table('reservations')
            ->where('id', $reservation)
            ->whereIn('tenant_id', $this->tenantIds())
            ->first(['id', 'status']);
        abort_unless($row, 404, 'Reservasi tidak ditemukan.');

        $transitions = [
            'pending' => ['confirmed', 'cancelled'],
            'confirmed' => ['arrived', 'cancelled'],
            'arrived' => ['seated', 'cancelled'],
            'seated' => ['completed'],
            'completed' => [],
            'cancelled' => [],
        ];
        abort_unless(
            in_array($validated['status'], $transitions[$row->status] ?? [], true),
            422,
            'Status reservasi tidak dapat diubah ke status tersebut.'
        );

        DB::table('reservations')->where('id', $reservation)->update([
            'status' => $validated['status'],
            'updated_at' => now(),
        ]);

        return back()->with('success', 'Status reservasi berhasil diperbarui.');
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
        $tenantId = $this->tenantForRequest(request(), false);
        $tenants = Tenant::whereIn('id', $this->tenantIds())->orderBy('name')->get(['id', 'name']);
        $programs = DB::table('loyalty_programs')
            ->where('tenant_id', $tenantId)
            ->latest()
            ->paginate(15)
            ->withQueryString();
        $customers = DB::table('customers')
            ->where('tenant_id', $tenantId)
            ->whereNull('deleted_at')
            ->orderBy('name')
            ->get(['id', 'name', 'points_balance']);
        $pointTransactions = DB::table('loyalty_point_transactions')
            ->join('customers', 'customers.id', '=', 'loyalty_point_transactions.customer_id')
            ->leftJoin('users', 'users.id', '=', 'loyalty_point_transactions.created_by')
            ->where('loyalty_point_transactions.tenant_id', $tenantId)
            ->latest('loyalty_point_transactions.created_at')
            ->select([
                'loyalty_point_transactions.id',
                'loyalty_point_transactions.type',
                'loyalty_point_transactions.points',
                'loyalty_point_transactions.note',
                'loyalty_point_transactions.created_at',
                'customers.name as customer_name',
                'users.name as administrator_name',
            ])
            ->paginate(15, ['*'], 'points_page')
            ->withQueryString();

        return view('features.loyalty', compact('tenantId', 'tenants', 'programs', 'customers', 'pointTransactions'));
    }

    public function storeLoyaltyProgram(Request $request): RedirectResponse
    {
        $tenantId = $this->tenantForRequest($request);
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'spend_amount' => ['required', 'integer', 'min:1'],
            'points_earned' => ['required', 'integer', 'min:1'],
            'reward_points' => ['required', 'integer', 'min:1'],
            'reward_amount' => ['required', 'integer', 'min:1'],
        ]);
        $validated['tenant_id'] = $tenantId;
        $validated['is_active'] = true;
        $validated['created_at'] = now();
        $validated['updated_at'] = now();
        DB::table('loyalty_programs')->insert($validated);

        return back()->with('success', 'Program loyalitas berhasil ditambahkan.');
    }

    public function updateLoyaltyProgram(Request $request, int $program): RedirectResponse
    {
        $tenantId = $this->tenantForRequest($request);
        $programRow = DB::table('loyalty_programs')
            ->where('id', $program)
            ->where('tenant_id', $tenantId)
            ->first();
        abort_unless($programRow, 404, 'Program loyalitas tidak ditemukan.');

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'spend_amount' => ['required', 'integer', 'min:1'],
            'points_earned' => ['required', 'integer', 'min:1'],
            'reward_points' => ['required', 'integer', 'min:1'],
            'reward_amount' => ['required', 'integer', 'min:1'],
        ]);
        DB::table('loyalty_programs')->where('id', $programRow->id)->update([
            ...$validated,
            'updated_at' => now(),
        ]);

        return back()->with('success', 'Program loyalitas berhasil diperbarui.');
    }

    public function updateLoyaltyProgramStatus(Request $request, int $program): RedirectResponse
    {
        $tenantId = $this->tenantForRequest($request);
        $validated = $request->validate(['is_active' => ['required', 'boolean']]);
        $programRow = DB::table('loyalty_programs')
            ->where('id', $program)
            ->where('tenant_id', $tenantId)
            ->first(['id']);
        abort_unless($programRow, 404, 'Program loyalitas tidak ditemukan.');
        $isActive = (bool) $validated['is_active'];
        DB::table('loyalty_programs')->where('id', $programRow->id)->update([
            'is_active' => $isActive,
            'updated_at' => now(),
        ]);

        return back()->with(
            'success',
            $isActive ? 'Program loyalitas diaktifkan.' : 'Program loyalitas dinonaktifkan.'
        );
    }

    public function adjustLoyaltyPoints(Request $request, int $customer): RedirectResponse
    {
        $tenantId = $this->tenantForRequest($request);
        $validated = $request->validate([
            'adjustment' => ['required', 'in:add,deduct'],
            'points' => ['required', 'integer', 'min:1', 'max:2147483647'],
            'note' => ['required', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($validated, $tenantId, $customer) {
            $customerRow = DB::table('customers')
                ->where('id', $customer)
                ->where('tenant_id', $tenantId)
                ->whereNull('deleted_at')
                ->lockForUpdate()
                ->first(['id', 'points_balance']);
            abort_unless($customerRow, 404, 'Pelanggan tidak ditemukan.');

            $points = (int) $validated['points'];
            $balance = (int) $customerRow->points_balance;
            if ($validated['adjustment'] === 'deduct') {
                abort_if($points > $balance, 422, 'Saldo poin pelanggan tidak mencukupi.');
                $newBalance = $balance - $points;
                $type = 'redeemed';
            } else {
                abort_if($balance > PHP_INT_MAX - $points, 422, 'Saldo poin melebihi batas yang didukung.');
                $newBalance = $balance + $points;
                $type = 'earned';
            }

            DB::table('customers')->where('id', $customerRow->id)->update([
                'points_balance' => $newBalance,
                'updated_at' => now(),
            ]);
            DB::table('loyalty_point_transactions')->insert([
                'tenant_id' => $tenantId,
                'customer_id' => $customerRow->id,
                'type' => $type,
                'points' => $points,
                'note' => $validated['note'],
                'created_by' => auth()->id(),
                'created_at' => now(),
            ]);
        });

        return back()->with('success', 'Saldo poin pelanggan berhasil disesuaikan.');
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

    public function redeemGiftCard(Request $request, int $giftCard): RedirectResponse
    {
        $validated = $request->validate([
            'amount' => ['required', 'integer', 'min:1'],
        ]);
        $tenantId = $this->currentTenantId();
        DB::transaction(function () use ($validated, $tenantId, $giftCard) {
            $card = DB::table('gift_cards')
                ->where('id', $giftCard)
                ->where('tenant_id', $tenantId)
                ->lockForUpdate()
                ->first();
            abort_unless($card, 404, 'Gift card tidak ditemukan.');
            abort_unless(
                $card->status === 'active'
                    && (int) $card->balance > 0
                    && ($card->expires_at === null || $card->expires_at >= today()->toDateString()),
                422,
                'Gift card tidak aktif atau sudah kedaluwarsa.'
            );
            abort_if(
                (int) $validated['amount'] > (int) $card->balance,
                422,
                'Jumlah penukaran melebihi saldo gift card.'
            );

            $newBalance = (int) $card->balance - (int) $validated['amount'];
            DB::table('gift_cards')->where('id', $giftCard)->update([
                'balance' => $newBalance,
                'status' => $newBalance === 0 ? 'redeemed' : 'active',
                'updated_at' => now(),
            ]);
            DB::table('gift_card_transactions')->insert([
                'tenant_id' => $tenantId,
                'gift_card_id' => $giftCard,
                'cashier_id' => auth()->id(),
                'amount' => $validated['amount'],
                'created_at' => now(),
            ]);
        });

        return back()->with('success', 'Saldo gift card berhasil ditukarkan.');
    }

    public function vouchers(): View
    {
        $tenantId = $this->tenantForRequest(request(), false);
        $tenantIds = $this->tenantIds();
        $vouchers = DB::table('vouchers')
            ->where('tenant_id', $tenantId)
            ->latest()
            ->paginate(15)
            ->withQueryString();
        $usage = DB::table('voucher_claims')
            ->whereIn('voucher_id', $vouchers->getCollection()->pluck('id'))
            ->selectRaw('voucher_id, COUNT(*) as claim_count, SUM(CASE WHEN used_at IS NOT NULL THEN 1 ELSE 0 END) as used_count')
            ->groupBy('voucher_id')
            ->get()
            ->keyBy('voucher_id');
        $claimedCustomerIds = DB::table('voucher_claims')
            ->whereIn('voucher_id', $vouchers->getCollection()->pluck('id'))
            ->get(['voucher_id', 'customer_id'])
            ->groupBy('voucher_id')
            ->map(fn ($claims) => $claims->pluck('customer_id')->map(fn ($id) => (int) $id)->all());
        $customers = DB::table('customers')
            ->where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->whereNull('deleted_at')
            ->orderBy('name')
            ->get(['id', 'name']);
        $claims = DB::table('voucher_claims')
            ->join('vouchers', 'vouchers.id', '=', 'voucher_claims.voucher_id')
            ->join('customers', 'customers.id', '=', 'voucher_claims.customer_id')
            ->where('voucher_claims.tenant_id', $tenantId)
            ->latest('voucher_claims.claimed_at')
            ->select([
                'voucher_claims.id',
                'vouchers.code',
                'customers.name as customer_name',
                'voucher_claims.claimed_at',
                'voucher_claims.used_at',
            ])
            ->paginate(15, ['*'], 'claims_page')
            ->withQueryString();

        $tenants = Tenant::whereIn('id', $tenantIds)->orderBy('name')->get(['id', 'name']);

        return view('features.vouchers', compact('tenantId', 'tenants', 'vouchers', 'usage', 'customers', 'claims', 'claimedCustomerIds'));
    }

    public function storeVoucher(Request $request): RedirectResponse
    {
        $tenantId = $this->tenantForRequest($request);
        $validated = $request->validate([
            'code' => ['required', 'alpha_dash', 'max:40'],
            'name' => ['required', 'string', 'max:150'],
            'discount_type' => ['required', 'in:fixed,percentage'],
            'discount_value' => ['required', 'numeric', 'gt:0'],
            'starts_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'usage_limit' => ['nullable', 'integer', 'min:1'],
        ]);
        if ($validated['discount_type'] === 'percentage' && $validated['discount_value'] > 100) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'discount_value' => 'Diskon persentase tidak boleh lebih dari 100%.',
            ]);
        }

        $code = Str::upper($validated['code']);
        abort_if(
            DB::table('vouchers')->where('tenant_id', $tenantId)->where('code', $code)->exists(),
            422,
            'Kode voucher sudah digunakan tenant ini.'
        );
        DB::table('vouchers')->insert([
            'tenant_id' => $tenantId,
            'code' => $code,
            'name' => $validated['name'],
            'discount_type' => $validated['discount_type'],
            'discount_value' => $validated['discount_value'],
            'starts_at' => $validated['starts_at'] ?? null,
            'expires_at' => $validated['expires_at'] ?? null,
            'usage_limit' => $validated['usage_limit'] ?? null,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return back()->with('success', 'Voucher berhasil dibuat.');
    }

    public function updateVoucher(Request $request, int $voucher): RedirectResponse
    {
        $tenantId = $this->tenantForRequest($request);
        $validated = $request->validate([
            'code' => [
                'required',
                'alpha_dash',
                'max:40',
                Rule::unique('vouchers', 'code')->where('tenant_id', $tenantId)->ignore($voucher),
            ],
            'name' => ['required', 'string', 'max:150'],
            'discount_type' => ['required', 'in:fixed,percentage'],
            'discount_value' => ['required', 'numeric', 'gt:0'],
            'starts_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'usage_limit' => ['nullable', 'integer', 'min:1'],
        ]);
        if ($validated['discount_type'] === 'percentage' && $validated['discount_value'] > 100) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'discount_value' => 'Diskon persentase tidak boleh lebih dari 100%.',
            ]);
        }

        $voucherRow = DB::table('vouchers')->where('id', $voucher)->where('tenant_id', $tenantId)->first(['id']);
        abort_unless($voucherRow, 404, 'Voucher tidak ditemukan.');

        DB::table('vouchers')->where('id', $voucher)->update([
            ...$validated,
            'code' => Str::upper($validated['code']),
            'updated_at' => now(),
        ]);

        return back()->with('success', 'Voucher berhasil diperbarui.');
    }

    public function updateVoucherStatus(Request $request, int $voucher): RedirectResponse
    {
        $tenantId = $this->tenantForRequest($request);
        $validated = $request->validate(['is_active' => ['required', 'boolean']]);
        $voucherRow = DB::table('vouchers')->where('id', $voucher)->where('tenant_id', $tenantId)->first(['id']);
        abort_unless($voucherRow, 404, 'Voucher tidak ditemukan.');

        DB::table('vouchers')->where('id', $voucher)->update([
            'is_active' => (bool) $validated['is_active'],
            'updated_at' => now(),
        ]);

        return back()->with(
            'success',
            $validated['is_active'] ? 'Voucher berhasil diaktifkan.' : 'Voucher berhasil dinonaktifkan.'
        );
    }

    public function claimVoucher(Request $request, int $voucher): RedirectResponse
    {
        $validated = $request->validate(['customer_id' => ['required', 'integer']]);
        $tenantId = $this->tenantForRequest($request);
        DB::transaction(function () use ($validated, $tenantId, $voucher) {
            $voucherRow = DB::table('vouchers')
                ->where('id', $voucher)
                ->where('tenant_id', $tenantId)
                ->lockForUpdate()
                ->first();
            abort_unless($voucherRow, 404, 'Voucher tidak ditemukan.');
            abort_unless(
                $voucherRow->is_active
                    && (! $voucherRow->starts_at || $voucherRow->starts_at <= today()->toDateString())
                    && (! $voucherRow->expires_at || $voucherRow->expires_at >= today()->toDateString()),
                422,
                'Voucher belum aktif atau sudah kedaluwarsa.'
            );
            if ($voucherRow->usage_limit !== null) {
                $usedCount = DB::table('voucher_claims')
                    ->where('voucher_id', $voucher)
                    ->whereNotNull('used_at')
                    ->count();
                abort_if($usedCount >= $voucherRow->usage_limit, 422, 'Batas penggunaan voucher sudah tercapai.');
            }
            $customer = DB::table('customers')
                ->where('id', $validated['customer_id'])
                ->where('tenant_id', $tenantId)
                ->where('is_active', true)
                ->whereNull('deleted_at')
                ->first(['id']);
            abort_unless($customer, 404, 'Pelanggan tidak ditemukan.');
            abort_if(
                DB::table('voucher_claims')
                    ->where('voucher_id', $voucher)
                    ->where('customer_id', $customer->id)
                    ->exists(),
                422,
                'Pelanggan sudah mengklaim voucher ini.'
            );

            DB::table('voucher_claims')->insert([
                'tenant_id' => $tenantId,
                'voucher_id' => $voucher,
                'customer_id' => $customer->id,
                'claimed_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        return back()->with('success', 'Voucher berhasil diklaim oleh pelanggan.');
    }

    public function subscription(): View
    {
        $plans = SubscriptionPlan::where('is_active', true)
            ->orderBy('price')
            ->get();
        $tenantId = $this->currentTenantId();
        $tenant = DB::table('tenants')->where('id', $tenantId)->first();
        $activePlan = DB::table('subscription_payment_requests')
            ->where('tenant_id', $tenantId)
            ->where('status', 'approved')
            ->orderByDesc('reviewed_at')
            ->first(['plan_name', 'billing_period']);
        $paymentRequests = DB::table('subscription_payment_requests')
            ->where('tenant_id', $tenantId)
            ->orderByDesc('id')
            ->limit(10)
            ->get();

        return view('features.subscription', compact('plans', 'tenant', 'activePlan', 'paymentRequests'));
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

        $bank = config('services.subscription_payment');
        $bankTransferAvailable = filled($bank['bank_name'] ?? null)
            && filled($bank['account_name'] ?? null)
            && filled($bank['account_number'] ?? null);

        return view('features.subscription-checkout', [
            'plan' => $plan,
            'bank' => $bank,
            'bankTransferAvailable' => $bankTransferAvailable,
        ]);
    }

    public function storeSubscriptionPaymentRequest(Request $request): RedirectResponse
    {
        $user = auth()->user();
        abort_unless(
            $user->tenant_id && $user->role?->slug === 'tenant-owner',
            403,
            'Pengajuan pembayaran hanya tersedia untuk pemilik tenant.'
        );
        $tenantId = (int) $user->tenant_id;
        $validated = $request->validate([
            'plan_id' => ['required', 'integer', 'min:1'],
            'payment_method' => ['required', 'in:cash,bank_transfer'],
            'reference_number' => [
                'required_if:payment_method,bank_transfer',
                'nullable',
                'string',
                'max:100',
            ],
        ]);

        $bank = config('services.subscription_payment');
        $bankTransferAvailable = filled($bank['bank_name'] ?? null)
            && filled($bank['account_name'] ?? null)
            && filled($bank['account_number'] ?? null);
        if ($validated['payment_method'] === 'bank_transfer' && ! $bankTransferAvailable) {
            return back()
                ->withInput()
                ->withErrors(['payment_method' => 'Pembayaran transfer belum dikonfigurasi. Silakan pilih tunai.']);
        }

        $plan = SubscriptionPlan::where('is_active', true)->findOrFail($validated['plan_id']);

        DB::transaction(function () use ($tenantId, $plan, $validated): void {
            DB::table('tenants')->where('id', $tenantId)->lockForUpdate()->first();
            $hasPendingRequest = DB::table('subscription_payment_requests')
                ->where('tenant_id', $tenantId)
                ->where('status', 'pending')
                ->exists();
            abort_if($hasPendingRequest, 409, 'Masih ada pembayaran yang menunggu verifikasi.');

            DB::table('subscription_payment_requests')->insert([
                'tenant_id' => $tenantId,
                'subscription_plan_id' => $plan->id,
                'plan_name' => $plan->name,
                'billing_period' => $plan->billing_period,
                'amount' => $plan->price,
                'payment_method' => $validated['payment_method'],
                'reference_number' => $validated['reference_number'] ?? null,
                'status' => 'pending',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        return redirect()
            ->route('subscription.index')
            ->with('success', 'Permintaan pembayaran berhasil dikirim dan menunggu verifikasi admin.');
    }

    private function currentTenantId(): int
    {
        $user = auth()->user();
        $tenantId = in_array($user->role?->slug, ['tenant-owner', 'tenant-supervisor'], true) || ! $user->foodcourt_id
            ? ($user->tenant_id ?? ($this->tenantIds()[0] ?? null))
            : ($this->tenantIds()[0] ?? null);
        abort_if(! $tenantId, 403, 'Tenant belum dipilih.');

        return (int) $tenantId;
    }

    private function tenantForRequest(Request $request, bool $required = true): int
    {
        $user = auth()->user();
        $isTenantOwner = in_array($user->role?->slug, ['tenant-owner', 'tenant-supervisor'], true);
        $validated = $request->validate([
            'tenant_id' => $isTenantOwner
                ? ['prohibited']
                : [
                    $required ? 'required' : 'nullable',
                    'integer',
                    Rule::in(array_map('intval', $this->tenantIds())),
                ],
        ]);
        $tenantId = $isTenantOwner
            ? $user->tenant_id
            : ($validated['tenant_id'] ?? $this->tenantIds()[0] ?? null);
        abort_if(! $tenantId, 403, 'Tenant belum dipilih.');

        return (int) $tenantId;
    }
}
