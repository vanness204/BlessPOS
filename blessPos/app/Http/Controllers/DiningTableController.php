<?php

namespace App\Http\Controllers;

use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\SvgWriter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class DiningTableController extends Controller
{
    private function tenantIds(): array
    {
        $user = auth()->user();

        if (in_array($user->role?->slug, ['tenant-owner', 'tenant-supervisor'], true)) {
            return $user->tenant_id ? [(int) $user->tenant_id] : [];
        }

        if (in_array($user->role?->slug, ['bless-pos-super-admin', 'foodcourt-owner-admin'], true)) {
            return DB::table('tenants')->pluck('id')->map(fn ($id) => (int) $id)->all();
        }

        if ($user->foodcourt_id) {
            return DB::table('tenants')
                ->where('foodcourt_id', $user->foodcourt_id)
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();
        }

        if ($user->tenant_id) {
            return [(int) $user->tenant_id];
        }

        return DB::table('tenants')->pluck('id')->map(fn ($id) => (int) $id)->all();
    }

    public function index(): View
    {
        $tenantIds = $this->tenantIds();
        $tables = DB::table('dining_tables')
            ->leftJoin('tenants', 'tenants.id', '=', 'dining_tables.tenant_id')
            ->whereIn('dining_tables.tenant_id', $tenantIds)
            ->orderBy('dining_tables.tenant_id')
            ->orderBy('dining_tables.floor')
            ->orderBy('dining_tables.table_number')
            ->get([
                'dining_tables.*',
                'tenants.name as tenant_name',
            ]);

        $sessions = DB::table('table_sessions')
            ->join('dining_tables', 'dining_tables.id', '=', 'table_sessions.dining_table_id')
            ->whereIn('dining_tables.tenant_id', $tenantIds)
            ->where('table_sessions.status', 'open')
            ->get([
                'table_sessions.*',
                'dining_tables.table_number',
                'dining_tables.floor',
            ]);
        $orders = DB::table('customer_qr_orders')
            ->join('dining_tables', 'dining_tables.id', '=', 'customer_qr_orders.dining_table_id')
            ->whereIn('customer_qr_orders.tenant_id', $tenantIds)
            ->whereIn('customer_qr_orders.status', ['pending', 'accepted', 'preparing', 'ready'])
            ->orderByDesc('customer_qr_orders.created_at')
            ->limit(50)
            ->get([
                'customer_qr_orders.*',
                'dining_tables.table_number',
                'dining_tables.floor',
            ]);
        $orderItems = DB::table('customer_qr_order_items')
            ->whereIn('customer_qr_order_id', $orders->pluck('id'))
            ->orderBy('id')
            ->get()
            ->groupBy('customer_qr_order_id');

        $tenants = DB::table('tenants')
            ->whereIn('id', $tenantIds)
            ->orderBy('name')
            ->get(['id', 'name']);
        $outlets = Schema::hasTable('outlets')
            ? DB::table('outlets')->whereIn('tenant_id', $tenantIds)->orderBy('name')->get(['id', 'tenant_id', 'name'])
            : collect();
        $websiteBaseUrl = rtrim((string) (config('services.website_url') ?: request()->getSchemeAndHttpHost()), '/');

        return view('dining-tables.index', compact('tables', 'sessions', 'orders', 'orderItems', 'tenants', 'outlets', 'websiteBaseUrl'));
    }

    public function store(Request $request): RedirectResponse
    {
        $tenantIds = $this->tenantIds();
        $data = $request->validate([
            'tenant_id' => ['nullable', 'integer'],
            'outlet_id' => ['nullable', 'integer'],
            'floor' => ['required', 'string', 'max:80'],
            'table_number' => ['required', 'string', 'max:80'],
            'capacity' => ['required', 'integer', 'min:1', 'max:500'],
        ]);
        $user = auth()->user();
        $tenantId = (int) ($data['tenant_id'] ?? (
            $user->role?->slug === 'tenant-owner'
                ? $user->tenant_id
                : ($tenantIds[0] ?? 0)
        ));
        abort_unless(in_array($tenantId, $tenantIds, true), 403, 'Tenant tidak dapat dikelola akun ini.');
        $outletId = $this->validatedOutletId($data['outlet_id'] ?? null, $tenantId);

        $this->ensureUniqueTable($tenantId, $outletId, $data['floor'], $data['table_number']);

        DB::table('dining_tables')->insert([
            'tenant_id' => $tenantId,
            'outlet_id' => $outletId,
            'floor' => trim($data['floor']),
            'table_number' => trim($data['table_number']),
            'capacity' => $data['capacity'],
            'qr_token' => Str::random(64),
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return back()->with('success', 'Meja dan QR pelanggan berhasil ditambahkan.');
    }

    public function update(Request $request, int $table): RedirectResponse
    {
        $record = $this->findManagedTable($table);
        $data = $request->validate([
            'outlet_id' => ['nullable', 'integer'],
            'floor' => ['required', 'string', 'max:80'],
            'table_number' => ['required', 'string', 'max:80'],
            'capacity' => ['required', 'integer', 'min:1', 'max:500'],
            'is_active' => ['required', 'boolean'],
        ]);
        $outletId = $this->validatedOutletId($data['outlet_id'] ?? null, (int) $record->tenant_id);
        $this->ensureUniqueTable(
            (int) $record->tenant_id,
            $outletId,
            $data['floor'],
            $data['table_number'],
            (int) $record->id
        );

        if (! $data['is_active'] && $this->hasOpenSession((int) $record->id)) {
            throw ValidationException::withMessages([
                'is_active' => 'Tutup sesi meja sebelum menonaktifkannya.',
            ]);
        }

        DB::table('dining_tables')->where('id', $record->id)->update([
            'outlet_id' => $outletId,
            'floor' => trim($data['floor']),
            'table_number' => trim($data['table_number']),
            'capacity' => $data['capacity'],
            'is_active' => $data['is_active'],
            'updated_at' => now(),
        ]);

        return back()->with('success', 'Pengaturan meja berhasil diperbarui.');
    }

    public function destroy(int $table): RedirectResponse
    {
        $record = $this->findManagedTable($table);
        if ($this->hasOpenSession((int) $record->id)) {
            throw ValidationException::withMessages([
                'table' => 'Tutup sesi meja sebelum menghapusnya.',
            ]);
        }
        if (DB::table('customer_qr_orders')->where('dining_table_id', $record->id)->exists()) {
            DB::table('dining_tables')->where('id', $record->id)->update([
                'is_active' => false,
                'updated_at' => now(),
            ]);

            return back()->with('success', 'Meja memiliki riwayat pesanan, jadi dinonaktifkan agar riwayat tetap tersimpan.');
        }

        DB::table('dining_tables')->where('id', $record->id)->delete();

        return back()->with('success', 'Meja berhasil dihapus.');
    }

    public function closeSession(int $session): RedirectResponse
    {
        DB::transaction(function () use ($session) {
            $candidate = DB::table('table_sessions')
                ->join('dining_tables', 'dining_tables.id', '=', 'table_sessions.dining_table_id')
                ->where('table_sessions.id', $session)
                ->whereIn('dining_tables.tenant_id', $this->tenantIds())
                ->where('table_sessions.status', 'open')
                ->first(['table_sessions.id', 'table_sessions.dining_table_id']);
            abort_if(! $candidate, 404, 'Sesi meja tidak ditemukan.');

            DB::table('dining_tables')
                ->where('id', $candidate->dining_table_id)
                ->lockForUpdate()
                ->first();
            $record = DB::table('table_sessions')
                ->where('id', $candidate->id)
                ->where('status', 'open')
                ->lockForUpdate()
                ->first();
            abort_if(! $record, 404, 'Sesi meja tidak ditemukan.');

            if (DB::table('customer_qr_orders')
                ->where('table_session_id', $record->id)
                ->whereIn('status', ['pending', 'accepted', 'preparing', 'ready'])
                ->exists()) {
                throw ValidationException::withMessages([
                    'session' => 'Selesaikan atau tolak semua pesanan QR sebelum mengosongkan meja.',
                ]);
            }

            DB::table('table_sessions')->where('id', $record->id)->update([
                'status' => 'closed',
                'closed_at' => now(),
                'updated_at' => now(),
            ]);
        });

        return back()->with('success', 'Sesi meja ditutup dan meja kembali kosong.');
    }

    public function updateOrderStatus(Request $request, int $order): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:accepted,preparing,ready,completed,rejected'],
        ]);
        DB::transaction(function () use ($data, $order) {
            $record = DB::table('customer_qr_orders')
                ->where('id', $order)
                ->whereIn('tenant_id', $this->tenantIds())
                ->lockForUpdate()
                ->first();
            abort_if(! $record, 404, 'Pesanan QR tidak ditemukan.');
            abort_unless(
                ! (
                    Schema::hasColumn('customer_qr_orders', 'payment_status') &&
                    $record->payment_status === 'paid' &&
                    $data['status'] === 'rejected'
                ),
                422,
                'Pesanan yang sudah dibayar tidak dapat ditolak.'
            );

            $allowedTransitions = [
                'pending' => ['accepted', 'rejected'],
                'accepted' => ['preparing', 'rejected'],
                'preparing' => ['ready', 'rejected'],
                'ready' => ['completed', 'rejected'],
            ];
            abort_unless(
                in_array($data['status'], $allowedTransitions[$record->status] ?? [], true),
                422,
                'Status pesanan tidak dapat diubah ke pilihan tersebut.'
            );

            DB::table('customer_qr_orders')->where('id', $record->id)->update([
                'status' => $data['status'],
                'accepted_at' => $data['status'] === 'accepted' ? now() : $record->accepted_at,
                'accepted_by' => $data['status'] === 'accepted' ? auth()->id() : $record->accepted_by,
                'updated_at' => now(),
            ]);
        });

        return back()->with('success', 'Status pesanan QR berhasil diperbarui.');
    }

    public function qr(int $table): Response
    {
        $record = $this->findManagedTable($table);
        abort_unless($record->is_active, 404);
        $url = $this->customerUrl($record->qr_token);
        $qrCode = new QrCode(
            data: $url,
            errorCorrectionLevel: ErrorCorrectionLevel::Medium,
            size: 320,
            margin: 12,
        );
        $svg = (new SvgWriter)->write($qrCode)->getString();

        return response($svg, 200, ['Content-Type' => 'image/svg+xml']);
    }

    public function customerOrder(string $token): View
    {
        $table = DB::table('dining_tables')
            ->join('tenants', 'tenants.id', '=', 'dining_tables.tenant_id')
            ->where('dining_tables.qr_token', $token)
            ->where('dining_tables.is_active', true)
            ->first([
                'dining_tables.*',
                'tenants.name as tenant_name',
            ]);
        abort_if(! $table, 404, 'QR meja tidak valid atau meja sedang dinonaktifkan.');
        abort_unless($this->isTenantActive((int) $table->tenant_id), 404, 'Tenant tidak aktif.');

        $productFields = ['products.id', 'products.name', 'products.category_id', 'products.selling_price', 'products.stock'];
        $productFields[] = Schema::hasColumn('products', 'description')
            ? 'products.description'
            : DB::raw('NULL as description');
        $productFields[] = Schema::hasColumn('products', 'image_path')
            ? 'products.image_path'
            : DB::raw('NULL as image_path');
        $productFields[] = DB::raw('categories.name as category_name');
        $products = DB::table('products')
            ->leftJoin('categories', 'categories.id', '=', 'products.category_id')
            ->where('products.tenant_id', $table->tenant_id)
            ->where('products.is_active', true)
            ->where('products.stock', '>', 0)
            ->orderBy('products.name')
            ->get($productFields);
        $categories = DB::table('categories')
            ->where('tenant_id', $table->tenant_id)
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'parent_id']);

        return view('dining-tables.customer-order', compact('table', 'products', 'categories'));
    }

    public function storeCustomerOrder(Request $request, string $token): View
    {
        $table = DB::table('dining_tables')
            ->where('qr_token', $token)
            ->where('is_active', true)
            ->first();
        abort_if(! $table, 404, 'QR meja tidak valid atau meja sedang dinonaktifkan.');
        abort_unless($this->isTenantActive((int) $table->tenant_id), 404, 'Tenant tidak aktif.');

        $data = $request->validate([
            'customer_name' => ['nullable', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30'],
            'guest_count' => ['required', 'integer', 'min:1', 'max:500'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'distinct'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:50'],
            'items.*.note' => ['nullable', 'string', 'max:500'],
        ]);
        if ((int) $data['guest_count'] > (int) $table->capacity) {
            throw ValidationException::withMessages([
                'guest_count' => "Jumlah pelanggan melebihi kapasitas meja ({$table->capacity} orang).",
            ]);
        }

        $order = DB::transaction(function () use ($data, $table) {
            $lockedTable = DB::table('dining_tables')
                ->where('id', $table->id)
                ->where('is_active', true)
                ->lockForUpdate()
                ->first();
            abort_if(! $lockedTable, 404, 'Meja tidak tersedia.');

            $session = DB::table('table_sessions')
                ->where('dining_table_id', $lockedTable->id)
                ->where('status', 'open')
                ->lockForUpdate()
                ->first();
            if (! $session) {
                $sessionId = DB::table('table_sessions')->insertGetId([
                    'tenant_id' => $lockedTable->tenant_id,
                    'dining_table_id' => $lockedTable->id,
                    'customer_count' => $data['guest_count'],
                    'status' => 'open',
                    'opened_at' => now(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            } else {
                $sessionId = $session->id;
            }

            $products = DB::table('products')
                ->where('tenant_id', $lockedTable->tenant_id)
                ->where('is_active', true)
                ->whereIn('id', collect($data['items'])->pluck('product_id'))
                ->lockForUpdate()
                ->get()
                ->keyBy('id');
            if ($products->count() !== count($data['items'])) {
                throw ValidationException::withMessages([
                    'items' => 'Satu atau beberapa produk sudah tidak tersedia.',
                ]);
            }

            $total = 0;
            $pricedItems = [];
            foreach ($data['items'] as $item) {
                $product = $products->get($item['product_id']);
                if (! $product || (int) $product->stock < (int) $item['quantity']) {
                    throw ValidationException::withMessages([
                        'items' => 'Stok produk tidak mencukupi untuk pesanan ini.',
                    ]);
                }
                $lineTotal = (float) $product->selling_price * (int) $item['quantity'];
                $total += $lineTotal;
                $pricedItems[] = [
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'quantity' => $item['quantity'],
                    'unit_price' => $product->selling_price,
                    'line_total' => $lineTotal,
                    'note' => $item['note'] ?? null,
                ];
            }

            $orderId = DB::table('customer_qr_orders')->insertGetId([
                'tenant_id' => $lockedTable->tenant_id,
                'dining_table_id' => $lockedTable->id,
                'table_session_id' => $sessionId,
                'order_number' => 'QR-'.now()->format('ymdHis').'-'.Str::upper(Str::random(4)),
                'customer_name' => $data['customer_name'] ?? null,
                'phone' => $data['phone'] ?? null,
                'status' => 'pending',
                'total_amount' => $total,
                'notes' => $data['notes'] ?? null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            foreach ($pricedItems as $item) {
                DB::table('customer_qr_order_items')->insert($item + [
                    'customer_qr_order_id' => $orderId,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            return DB::table('customer_qr_orders')->where('id', $orderId)->first();
        });

        return view('dining-tables.order-confirmation', compact('order', 'table'));
    }

    private function findManagedTable(int $table): object
    {
        $record = DB::table('dining_tables')
            ->where('id', $table)
            ->whereIn('tenant_id', $this->tenantIds())
            ->first();
        abort_if(! $record, 404, 'Meja tidak ditemukan.');

        return $record;
    }

    private function hasOpenSession(int $tableId): bool
    {
        return DB::table('table_sessions')
            ->where('dining_table_id', $tableId)
            ->where('status', 'open')
            ->exists();
    }

    private function validatedOutletId(?int $outletId, int $tenantId): ?int
    {
        if ($outletId === null || $outletId === 0) {
            return null;
        }
        abort_unless(
            Schema::hasTable('outlets') &&
                DB::table('outlets')->where('id', $outletId)->where('tenant_id', $tenantId)->exists(),
            422,
            'Outlet tidak ditemukan pada tenant ini.'
        );

        return $outletId;
    }

    private function ensureUniqueTable(
        int $tenantId,
        ?int $outletId,
        string $floor,
        string $tableNumber,
        ?int $exceptId = null
    ): void {
        $query = DB::table('dining_tables')
            ->where('tenant_id', $tenantId)
            ->where('floor', trim($floor))
            ->where('table_number', trim($tableNumber));
        $outletId === null ? $query->whereNull('outlet_id') : $query->where('outlet_id', $outletId);
        if ($exceptId !== null) {
            $query->where('id', '<>', $exceptId);
        }
        if ($query->exists()) {
            throw ValidationException::withMessages([
                'table_number' => 'Nomor meja sudah digunakan pada lantai dan outlet tersebut.',
            ]);
        }
    }

    private function isTenantActive(int $tenantId): bool
    {
        $tenant = DB::table('tenants')->where('id', $tenantId)->first();
        if (! $tenant) {
            return false;
        }
        if (Schema::hasColumn('tenants', 'is_active') && ! $tenant->is_active) {
            return false;
        }
        if (Schema::hasColumn('tenants', 'status') && $tenant->status !== 'active') {
            return false;
        }

        return true;
    }

    private function customerUrl(string $token): string
    {
        $baseUrl = rtrim((string) (config('services.website_url') ?: request()->getSchemeAndHttpHost()), '/');

        return $baseUrl.route('customer-order.show', ['token' => $token], false);
    }
}
