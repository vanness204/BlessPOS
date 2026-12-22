<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Category;
use App\Models\Employee;
use App\Models\Foodcourt;
use App\Models\Product;
use App\Models\Role;
use App\Models\SubscriptionPlan;
use App\Models\Supplier;
use App\Models\Tenant;
use App\Models\Transaction;
use App\Models\User;
use Dompdf\Dompdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ManagementController extends Controller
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

    private function firstTenantId(): ?int
    {
        return $this->tenantIds()[0] ?? null;
    }

    public function foodcourts(): View
    {
        $foodcourts = Foodcourt::withCount('tenants')->latest()->paginate(12);

        return view('management.foodcourts', compact('foodcourts'));
    }

    public function storeFoodcourt(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'owner_name' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
        ]);
        $data['slug'] = Str::slug($data['name']).'-'.Str::lower(Str::random(5));
        $data['is_active'] = $request->has('is_active')
            ? $request->boolean('is_active')
            : true;
        Foodcourt::create($data);

        return back()->with('success', 'Foodcourt berhasil ditambahkan.');
    }

    public function updateFoodcourt(Request $request, Foodcourt $foodcourt): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'owner_name' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
        ]);
        $data['is_active'] = $request->boolean('is_active');
        $foodcourt->update($data);

        return back()->with('success', 'Foodcourt berhasil diperbarui.');
    }

    public function updateFoodcourtStatus(Request $request, Foodcourt $foodcourt): RedirectResponse
    {
        $validated = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);
        $foodcourt->update(['is_active' => $validated['is_active']]);

        return back()->with(
            'success',
            $validated['is_active']
                ? 'Foodcourt berhasil diaktifkan.'
                : 'Foodcourt dinonaktifkan.'
        );
    }

    public function tenants(): View
    {
        $tenantQuery = Tenant::with([
            'foodcourt',
            'users:id,tenant_id,name,username,email,is_active',
        ])->latest();
        $foodcourtQuery = Foodcourt::where('is_active', true);
        $tenants = $tenantQuery->paginate(12);
        $foodcourts = $foodcourtQuery->get();

        return view('management.tenants', compact('tenants', 'foodcourts'));
    }

    public function storeTenant(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'foodcourt_id' => ['required', 'exists:foodcourts,id'],
            'name' => ['required', 'string', 'max:255'],
            'owner_name' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:255'],
        ]);
        $data['slug'] = Str::slug($data['name']).'-'.Str::lower(Str::random(5));
        Tenant::create($data);

        return back()->with('success', 'Tenant berhasil ditambahkan.');
    }

    public function storeTenantUser(Request $request, Tenant $tenant): RedirectResponse
    {
        $this->authorizeTenantManagement($tenant);
        $request->merge([
            'username' => Str::lower(trim((string) $request->input('username'))),
        ]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'alpha_dash:ascii', 'min:3', 'max:50', 'unique:users,username'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'username.unique' => 'Username sudah digunakan. Silakan pilih username lain.',
        ]);
        $data['email'] = Str::lower($data['email']);

        $tenantRoleId = Role::query()->where('slug', 'tenant-owner')->value('id');
        if (! $tenantRoleId) {
            throw ValidationException::withMessages([
                'role' => 'Role akun tidak tersedia. Hubungi administrator.',
            ]);
        }

        $tenant->users()->create([
            'name' => $data['name'],
            'username' => Str::lower($data['username']),
            'email' => $data['email'],
            'password' => $data['password'],
            'role_id' => $tenantRoleId,
            'foodcourt_id' => $tenant->foodcourt_id,
            'is_active' => true,
        ]);

        return back()->with('success', 'Akun login berhasil ditambahkan ke tenant.');
    }

    public function users(): View
    {
        $user = auth()->user();
        abort_unless($user->role?->slug === 'tenant-owner' && $user->tenant_id, 403);

        $users = User::query()
            ->where('tenant_id', $user->tenant_id)
            ->with('role:id,name,slug')
            ->orderBy('name')
            ->paginate(20);

        return view('management.users', compact('users'));
    }

    public function storeUser(Request $request): RedirectResponse
    {
        $tenantOwner = auth()->user();
        abort_unless($tenantOwner->role?->slug === 'tenant-owner' && $tenantOwner->tenant_id, 403);
        $request->merge([
            'username' => Str::lower(trim((string) $request->input('username'))),
        ]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'alpha_dash:ascii', 'min:3', 'max:50', 'unique:users,username'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'account_role' => ['nullable', Rule::in(['tenant-owner', 'tenant-supervisor'])],
        ], [
            'username.unique' => 'Username sudah digunakan. Silakan pilih username lain.',
        ]);
        $data['email'] = Str::lower($data['email']);
        $roleSlug = $data['account_role'] ?? 'tenant-owner';
        $roleId = Role::query()->where('slug', $roleSlug)->value('id');
        if (! $roleId) {
            throw ValidationException::withMessages([
                'role' => 'Role akun tidak tersedia. Hubungi administrator.',
            ]);
        }

        $tenant = Tenant::findOrFail($tenantOwner->tenant_id);
        $tenant->users()->create([
            'name' => $data['name'],
            'username' => Str::lower($data['username']),
            'email' => $data['email'],
            'password' => $data['password'],
            'role_id' => $roleId,
            'foodcourt_id' => $tenant->foodcourt_id,
            'is_active' => true,
        ]);

        return back()->with('success', 'Akun pengguna berhasil dibuat.');
    }

    public function updateTenant(Request $request, Tenant $tenant): RedirectResponse
    {
        $this->authorizeTenantManagement($tenant);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'owner_name' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
        ]);
        $data['is_active'] = $request->boolean('is_active');
        $tenant->update($data);

        return back()->with('success', 'Tenant berhasil diperbarui.');
    }

    public function updateTenantStatus(Request $request, Tenant $tenant): RedirectResponse
    {
        $this->authorizeTenantManagement($tenant);
        $validated = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);
        $tenant->update(['is_active' => (bool) $validated['is_active']]);

        return back()->with(
            'success',
            $tenant->is_active
                ? 'Tenant berhasil diaktifkan.'
                : 'Tenant dinonaktifkan. Akun tenant tidak dapat masuk ke web atau API.'
        );
    }

    private function authorizeTenantManagement(Tenant $tenant): void
    {
        abort_unless(
            in_array(auth()->user()->role?->slug, ['bless-pos-super-admin', 'foodcourt-owner-admin'], true),
            403
        );
    }

    public function products(): View
    {
        $tenantIds = $this->tenantIds();
        $products = Product::whereIn('tenant_id', $tenantIds)->with('category')->latest()->paginate(15);
        $categories = Category::whereIn('tenant_id', $tenantIds)->get();
        $productBatches = DB::table('product_batches')
            ->whereIn('tenant_id', $tenantIds)
            ->whereIn('product_id', $products->getCollection()->pluck('id'))
            ->where('quantity_available', '>', 0)
            ->orderBy('expiry_date')
            ->get(['id', 'product_id', 'expiry_date', 'quantity_available'])
            ->groupBy('product_id');

        return view('management.products', compact('products', 'categories', 'productBatches'));
    }

    public function storeProduct(Request $request): RedirectResponse
    {
        $user = auth()->user();
        $tenantId = $user->role?->slug === 'tenant-owner'
            ? $user->tenant_id
            : $this->firstTenantId();
        abort_if(! $tenantId, 403, 'Tenant belum dipilih.');

        $data = $request->validate([
            'category_id' => ['required', 'string'],
            'name' => ['required', 'string', 'max:255'],
            'sku' => ['nullable', 'string', 'max:255'],
            'barcode' => ['nullable', 'string', 'max:255'],
            'cost_price' => ['required', 'numeric', 'min:0'],
            'selling_price' => ['required', 'numeric', 'min:0'],
            'stock' => ['required', 'integer', 'min:0'],
            'minimum_stock' => ['required', 'integer', 'min:0'],
            'expiry_date' => ['nullable', 'date'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,gif,webp', 'max:2048'],
        ]);
        if (! empty($data['expiry_date']) && (int) $data['stock'] === 0) {
            throw ValidationException::withMessages([
                'expiry_date' => 'Isi stok awal terlebih dahulu sebelum menetapkan tanggal kedaluwarsa.',
            ]);
        }
        $expiryDate = $data['expiry_date'] ?? null;
        unset($data['expiry_date']);
        if (in_array($data['category_id'], ['default:makanan', 'default:minuman'], true)) {
            $categoryName = $data['category_id'] === 'default:makanan' ? 'Makanan' : 'Minuman';
            $category = Category::firstOrCreate(
                ['tenant_id' => $tenantId, 'slug' => Str::slug($categoryName)],
                ['name' => $categoryName, 'is_active' => true]
            );
            $data['category_id'] = $category->id;
        } else {
            $category = Category::where('tenant_id', $tenantId)->find($data['category_id']);
            abort_unless($category, 404, 'Kategori tidak ditemukan.');
            $data['category_id'] = $category->id;
        }
        if ($request->hasFile('image')) {
            $data['image_path'] = $this->storeProductImage($request->file('image'));
        }
        $data['tenant_id'] = $tenantId;
        $data['is_active'] = true;
        DB::transaction(function () use ($data, $expiryDate, $tenantId): void {
            $product = Product::create($data);
            if ($expiryDate) {
                DB::table('product_batches')->insert([
                    'tenant_id' => $tenantId,
                    'product_id' => $product->id,
                    'purchase_id' => null,
                    'purchase_item_id' => null,
                    'expiry_date' => $expiryDate,
                    'quantity_received' => $product->stock,
                    'quantity_available' => $product->stock,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        });

        return back()->with('success', 'Produk berhasil ditambahkan.');
    }

    public function updateProduct(Request $request, Product $product): RedirectResponse
    {
        abort_unless(in_array((int) $product->tenant_id, array_map('intval', $this->tenantIds()), true), 403);
        $data = $request->validate([
            'category_id' => [
                'nullable',
                'integer',
                Rule::exists('categories', 'id')->where('tenant_id', $product->tenant_id),
            ],
            'name' => ['required', 'string', 'max:255'],
            'sku' => ['nullable', 'string', 'max:255'],
            'barcode' => ['nullable', 'string', 'max:255'],
            'cost_price' => ['required', 'numeric', 'min:0'],
            'selling_price' => ['required', 'numeric', 'min:0'],
            'stock' => ['required', 'integer', 'min:0'],
            'minimum_stock' => ['required', 'integer', 'min:0'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,gif,webp', 'max:2048'],
        ]);
        $trackedBatchStock = (int) DB::table('product_batches')
            ->where('product_id', $product->id)
            ->sum('quantity_available');
        if ((int) $data['stock'] < $trackedBatchStock) {
            return back()->withErrors([
                'stock' => 'Stok tidak boleh lebih kecil dari total stok batch yang masih tersedia.',
            ])->withInput();
        }
        if ($request->hasFile('image')) {
            $imagePath = $this->storeProductImage($request->file('image'));
            $previousImagePath = $product->image_path;
            $data['image_path'] = $imagePath;
        }
        $product->update($data);
        if (isset($previousImagePath)) {
            Storage::disk('public')->delete($previousImagePath);
        }

        return back()->with('success', 'Produk berhasil diperbarui.');
    }

    public function updateProductImage(Request $request, Product $product): RedirectResponse
    {
        abort_unless(in_array($product->tenant_id, $this->tenantIds(), true), 403);
        $validated = $request->validate([
            'image' => ['required', 'image', 'mimes:jpg,jpeg,png,gif,webp', 'max:2048'],
        ]);
        $imagePath = $this->storeProductImage($validated['image']);
        $previousImagePath = $product->image_path;
        $product->update(['image_path' => $imagePath]);

        if ($previousImagePath) {
            Storage::disk('public')->delete($previousImagePath);
        }

        return back()->with('success', 'Foto produk berhasil diperbarui.');
    }

    public function destroyProduct(Product $product): RedirectResponse
    {
        abort_unless(in_array($product->tenant_id, $this->tenantIds(), true), 403);
        $imagePath = $product->image_path;
        $product->delete();
        if ($imagePath) {
            Storage::disk('public')->delete($imagePath);
        }

        return back()->with('success', 'Produk berhasil dihapus.');
    }

    private function storeProductImage(UploadedFile $image): string
    {
        $imagePath = $image->store('products', 'public');
        if (! is_string($imagePath)) {
            throw new \RuntimeException('Foto produk gagal disimpan.');
        }

        return $imagePath;
    }

    public function suppliers(): View
    {
        $suppliers = Supplier::whereIn('tenant_id', $this->tenantIds())->latest()->paginate(15);

        return view('management.suppliers', compact('suppliers'));
    }

    public function storeSupplier(Request $request): RedirectResponse
    {
        $user = auth()->user();
        $tenantId = $user->role?->slug === 'tenant-owner'
            ? $user->tenant_id
            : $this->firstTenantId();
        abort_if(! $tenantId, 403);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'contact_name' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
        ]);
        $data['tenant_id'] = $tenantId;
        Supplier::create($data);

        return back()->with('success', 'Supplier berhasil ditambahkan.');
    }

    public function updateSupplier(Request $request, Supplier $supplier): RedirectResponse
    {
        abort_unless(in_array((int) $supplier->tenant_id, array_map('intval', $this->tenantIds()), true), 404);
        $supplier->update($request->validate([
            'name' => ['required', 'string', 'max:255'],
            'contact_name' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
        ]));

        return back()->with('success', 'Supplier berhasil diperbarui.');
    }

    public function destroySupplier(Supplier $supplier): RedirectResponse
    {
        abort_unless(in_array($supplier->tenant_id, $this->tenantIds(), true), 403);
        abort_if(
            DB::table('purchases')->where('supplier_id', $supplier->id)->exists()
                || DB::table('supplier_returns')->where('supplier_id', $supplier->id)->exists(),
            422,
            'Supplier yang memiliki riwayat pembelian atau retur tidak dapat dihapus.'
        );
        $supplier->delete();

        return back()->with('success', 'Supplier berhasil dihapus.');
    }

    public function employees(): View
    {
        $tenantIds = $this->tenantIds();
        $employees = Employee::whereIn('tenant_id', $tenantIds)
            ->with('tenant')
            ->latest()
            ->paginate(15);
        $activeEmployees = Employee::whereIn('tenant_id', $tenantIds)
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name']);
        $tenants = Tenant::whereIn('id', $tenantIds)->orderBy('name')->get(['id', 'name']);
        $attendance = Attendance::whereIn('tenant_id', $this->tenantIds())
            ->with('employee')->latest()->limit(20)->get();

        return view('management.employees', compact('employees', 'activeEmployees', 'attendance', 'tenants'));
    }

    public function exportEmployeesExcel(): BinaryFileResponse
    {
        $employees = $this->employeesForExport();
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Karyawan');
        $sheet->fromArray([
            'Tenant', 'Nama', 'Jabatan', 'Telepon', 'Mulai Kerja', 'Terakhir Kerja', 'Status Kepegawaian', 'Keaktifan',
        ], null, 'A1');
        $sheet->getStyle('A1:H1')->getFont()->setBold(true);
        $sheet->freezePane('A2');

        foreach ($employees as $index => $employee) {
            $row = $index + 2;
            $positionColors = match ($employee->position) {
                'Kasir' => ['fill' => 'D1FAE5', 'font' => '065F46'],
                'Barista' => ['fill' => 'E0F2FE', 'font' => '075985'],
                'Koki' => ['fill' => 'FEF3C7', 'font' => '92400E'],
                'Supervisor' => ['fill' => 'EDE9FE', 'font' => '5B21B6'],
                'Manajer' => ['fill' => 'FCE7F3', 'font' => '9D174D'],
                default => ['fill' => 'F1F5F9', 'font' => '475569'],
            };
            foreach ([
                'A' => $employee->tenant?->name ?? '-',
                'B' => $employee->name,
                'C' => $employee->position ?: '-',
                'D' => $employee->phone ?: '-',
                'E' => $employee->hire_date?->format('Y-m-d') ?? '-',
                'F' => $employee->last_working_date?->format('Y-m-d') ?? '-',
                'G' => $employee->employment_status_label,
                'H' => $employee->is_active ? 'Aktif' : 'Nonaktif',
            ] as $column => $value) {
                $sheet->setCellValueExplicit($column.$row, $value, DataType::TYPE_STRING);
            }
            $sheet->getStyle('A'.$row.':H'.$row)->getFill()->applyFromArray([
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => $positionColors['fill']],
            ]);
            $sheet->getStyle('C'.$row)->applyFromArray([
                'font' => [
                    'bold' => true,
                    'color' => ['rgb' => $positionColors['font']],
                ],
            ]);
        }

        return $this->downloadSpreadsheet(
            $spreadsheet,
            'daftar-karyawan-'.now()->format('Ymd-His').'.xlsx'
        );
    }

    public function exportEmployeesPdf(): Response
    {
        $pdf = new Dompdf;
        $pdf->loadHtml(view('management.employees-pdf', [
            'employees' => $this->employeesForExport(),
        ])->render(), 'UTF-8');
        $pdf->setPaper('A4', 'landscape');
        $pdf->render();

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="daftar-karyawan-'.now()->format('Ymd-His').'.pdf"',
        ]);
    }

    private function employeesForExport(): Collection
    {
        return Employee::whereIn('tenant_id', $this->tenantIds())
            ->with('tenant')
            ->orderBy('name')
            ->get();
    }

    public function storeEmployee(Request $request): RedirectResponse
    {
        $user = auth()->user();
        $roleSlug = $user->role?->slug;
        $isTenantOwner = $roleSlug === 'tenant-owner';
        $tenantIds = $this->tenantIds();
        $isTenantAdministrator = in_array($roleSlug, ['bless-pos-super-admin', 'foodcourt-owner-admin'], true);
        if (
            $user->tenant_id
            && ! Tenant::query()->whereKey($user->tenant_id)->exists()
            && ! $isTenantAdministrator
        ) {
            return back()
                ->withInput()
                ->withErrors([
                    'tenant_id' => 'Tenant pada akun ini tidak ditemukan. Hubungi administrator untuk memperbaiki penetapan tenant akun.',
                ]);
        }

        if ($tenantIds === []) {
            return back()
                ->withInput()
                ->withErrors(['tenant_id' => 'Buat tenant terlebih dahulu sebelum menambahkan karyawan.']);
        }

        $data = $request->validate([
            'tenant_id' => $isTenantOwner
                ? ['prohibited']
                : ['required', 'integer', Rule::in($tenantIds)],
            'name' => ['required', 'string', 'max:255'],
            'position' => ['required', 'in:Kasir,Barista,Koki,Supervisor,Manajer'],
            'phone' => ['nullable', 'string', 'max:30'],
            'hire_date' => ['nullable', 'date'],
            'last_working_date' => $isTenantOwner
                ? ['nullable', 'date', Rule::when($request->filled('hire_date'), ['after_or_equal:hire_date'])]
                : ['prohibited'],
            'employment_status' => $isTenantOwner
                ? ['nullable', Rule::in(['contract', 'newbie', 'permanent'])]
                : ['prohibited'],
            'mobile_pin' => ['nullable', 'digits:6'],
        ]);
        $mobilePin = $data['mobile_pin'] ?? null;
        unset($data['mobile_pin']);
        $data['tenant_id'] = $isTenantOwner ? (int) $user->tenant_id : (int) $data['tenant_id'];
        $data['employment_status'] = $data['employment_status'] ?? 'newbie';
        $data['is_active'] = true;
        $employee = Employee::create($data);
        if ($mobilePin) {
            $employee->forceFill(['pin_hash' => Hash::make($mobilePin)])->save();
        }

        return back()->with('success', 'Karyawan berhasil ditambahkan.');
    }

    public function updateEmployeeEmploymentStatus(Request $request, Employee $employee): RedirectResponse
    {
        $user = auth()->user();
        abort_unless(
            in_array($user->role?->slug, ['tenant-owner', 'tenant-supervisor'], true),
            403
        );
        abort_unless(
            in_array((int) $employee->tenant_id, array_map('intval', $this->tenantIds()), true),
            403
        );

        $validated = $request->validate([
            'employment_status' => ['required', Rule::in(['contract', 'newbie', 'permanent'])],
            'last_working_date' => ['nullable', 'date'],
        ]);
        if (
            ! empty($validated['last_working_date'])
            && $employee->hire_date
            && Carbon::parse($validated['last_working_date'])->lt($employee->hire_date)
        ) {
            throw ValidationException::withMessages([
                'last_working_date' => 'Tanggal terakhir kerja tidak boleh sebelum tanggal mulai kerja.',
            ]);
        }

        $changes = ['employment_status' => $validated['employment_status']];
        if ($request->has('last_working_date')) {
            $changes['last_working_date'] = $validated['last_working_date'] ?? null;
        }
        $employee->update($changes);

        return back()->with('success', 'Status kerja karyawan berhasil diperbarui.');
    }

    public function updateEmployeeStatus(Request $request, Employee $employee): RedirectResponse
    {
        $validated = $request->validate(['is_active' => ['required', 'boolean']]);
        abort_unless(
            in_array((int) $employee->tenant_id, array_map('intval', $this->tenantIds()), true),
            403
        );

        $isActive = (bool) $validated['is_active'];
        $employee->update(['is_active' => $isActive]);

        return back()->with(
            'success',
            $isActive ? 'Karyawan berhasil diaktifkan.' : 'Karyawan dinonaktifkan.'
        );
    }

    public function updateEmployeeMobilePin(Request $request, Employee $employee): RedirectResponse
    {
        $validated = $request->validate(['mobile_pin' => ['required', 'digits:6']]);
        abort_unless(in_array($employee->tenant_id, $this->tenantIds(), true), 403);

        DB::table('employees')->where('id', $employee->id)->update([
            'pin_hash' => Hash::make($validated['mobile_pin']),
            'updated_at' => now(),
        ]);

        return back()->with('success', 'PIN mobile karyawan berhasil diperbarui.');
    }

    public function storeAttendance(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'employee_id' => ['required', 'exists:employees,id'],
            'attendance_date' => ['required', 'date'],
            'clock_in' => ['nullable', 'date_format:H:i'],
            'clock_out' => ['nullable', 'date_format:H:i'],
            'status' => ['required', 'in:present,late,leave,absent,alpha'],
            'report' => [
                Rule::requiredIf(fn () => $request->input('status') === 'late'),
                'nullable',
                'string',
                'max:2000',
            ],
        ]);
        $employee = Employee::findOrFail($data['employee_id']);
        abort_unless(in_array($employee->tenant_id, $this->tenantIds(), true), 403);
        abort_unless($employee->is_active, 422, 'Karyawan nonaktif tidak dapat dicatat absensinya.');
        Attendance::updateOrCreate(
            ['tenant_id' => $employee->tenant_id, 'employee_id' => $employee->id, 'attendance_date' => $data['attendance_date']],
            [
                'clock_in' => ! empty($data['clock_in']) ? $data['attendance_date'].' '.$data['clock_in'] : null,
                'clock_out' => ! empty($data['clock_out']) ? $data['attendance_date'].' '.$data['clock_out'] : null,
                'status' => $data['status'],
                'report' => $data['report'] ?? null,
            ]
        );

        return back()->with('success', 'Absensi berhasil disimpan.');
    }

    public function reports(Request $request): View
    {
        $query = $this->reportTransactions($request);
        $sales = (clone $query)->sum('total');
        $transactionsCount = (clone $query)->count();
        $transactions = $query->latest()->paginate(15)->withQueryString();
        $cost = Product::whereIn('tenant_id', $this->tenantIds())->sum('cost_price');
        $tenantOptions = Tenant::whereIn('id', $this->tenantIds())->orderBy('name')->get(['id', 'name']);
        $filters = $request->only(['tenant_id', 'date_from', 'date_to']);

        return view('management.reports', compact(
            'transactions',
            'sales',
            'cost',
            'transactionsCount',
            'tenantOptions',
            'filters'
        ));
    }

    public function exportReportsExcel(Request $request): BinaryFileResponse
    {
        $transactions = $this->reportTransactions($request)->latest()->get();
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Penjualan');
        $sheet->fromArray([
            'Tenant',
            'Invoice',
            'Tanggal',
            'Kasir',
            'Metode Pembayaran',
            'Status',
            'Subtotal',
            'Diskon',
            'Pajak',
            'Biaya Layanan',
            'Total',
            'Dibayar',
            'Kembalian',
        ], null, 'A1');
        $sheet->getStyle('A1:M1')->getFont()->setBold(true);
        $sheet->freezePane('A2');

        foreach ($transactions as $index => $transaction) {
            $row = $index + 2;
            $paymentMethod = strtolower($transaction->payment_method);
            $paymentLabel = match ($paymentMethod) {
                'cash', 'tunai' => 'Tunai',
                'qris' => 'QRIS',
                'card' => 'Kartu',
                default => ucfirst($transaction->payment_method),
            };
            foreach ([
                'A' => $transaction->tenant?->name ?? '-',
                'B' => $transaction->invoice_number,
                'C' => $transaction->created_at?->format('Y-m-d H:i:s') ?? '',
                'D' => $transaction->cashier?->name ?? '-',
                'E' => $paymentLabel,
                'F' => $transaction->status,
            ] as $column => $value) {
                $sheet->setCellValueExplicit($column.$row, $value, DataType::TYPE_STRING);
            }
            $paymentColors = match ($paymentMethod) {
                'cash', 'tunai' => ['fill' => 'D1FAE5', 'font' => '065F46'],
                'qris' => ['fill' => 'E0F2FE', 'font' => '075985'],
                default => null,
            };
            if ($paymentColors !== null) {
                $sheet->getStyle('A'.$row.':M'.$row)->getFill()->applyFromArray([
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => $paymentColors['fill']],
                ]);
                $sheet->getStyle('E'.$row)->getFont()->applyFromArray([
                    'bold' => true,
                    'color' => ['rgb' => $paymentColors['font']],
                ]);
            }
            foreach ([
                'G' => $transaction->subtotal,
                'H' => $transaction->discount,
                'I' => $transaction->tax,
                'J' => $transaction->service_fee,
                'K' => $transaction->total,
                'L' => $transaction->paid_amount,
                'M' => $transaction->change_amount,
            ] as $column => $value) {
                $sheet->setCellValue($column.$row, (float) $value);
            }
        }

        return $this->downloadSpreadsheet(
            $spreadsheet,
            'laporan-penjualan-'.now()->format('Ymd-His').'.xlsx'
        );
    }

    private function downloadSpreadsheet(Spreadsheet $spreadsheet, string $filename): BinaryFileResponse
    {
        $temporaryFile = tempnam(sys_get_temp_dir(), 'blesspos-excel-');
        if ($temporaryFile === false) {
            throw new \RuntimeException('Tidak dapat menyiapkan file ekspor Excel.');
        }

        try {
            (new Xlsx($spreadsheet))->save($temporaryFile);
        } finally {
            $spreadsheet->disconnectWorksheets();
        }

        return response()->download($temporaryFile, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    public function exportReportsPdf(Request $request): Response
    {
        $transactions = $this->reportTransactions($request)->latest()->get();
        $pdf = new Dompdf;
        $pdf->loadHtml(view('management.reports-pdf', [
            'transactions' => $transactions,
            'sales' => $transactions->sum('total'),
            'filters' => $request->only(['tenant_id', 'date_from', 'date_to']),
        ])->render(), 'UTF-8');
        $pdf->setPaper('A4', 'landscape');
        $pdf->render();

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="laporan-penjualan-'.now()->format('Ymd-His').'.pdf"',
        ]);
    }

    private function reportTransactions(Request $request): Builder
    {
        $tenantIds = $this->tenantIds();
        $filters = $request->validate([
            'tenant_id' => ['nullable', 'integer', Rule::in($tenantIds)],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date'],
        ]);

        if (
            isset($filters['date_from'], $filters['date_to']) &&
            $filters['date_to'] < $filters['date_from']
        ) {
            throw ValidationException::withMessages([
                'date_to' => 'Tanggal akhir tidak boleh sebelum tanggal awal.',
            ]);
        }

        return Transaction::query()
            ->with(['tenant:id,name', 'cashier:id,name'])
            ->whereIn('tenant_id', $tenantIds)
            ->when(
                $filters['tenant_id'] ?? null,
                fn (Builder $query, int|string $tenantId) => $query->where('tenant_id', $tenantId)
            )
            ->when(
                $filters['date_from'] ?? null,
                fn (Builder $query, string $date) => $query->whereDate('created_at', '>=', $date)
            )
            ->when(
                $filters['date_to'] ?? null,
                fn (Builder $query, string $date) => $query->whereDate('created_at', '<=', $date)
            );
    }

    public function settings(): View
    {
        $foodcourt = auth()->user()->foodcourt;
        $tenant = auth()->user()->tenant;

        return view('management.settings', compact('foodcourt', 'tenant'));
    }

    public function subscriptionPlans(): View
    {
        $plans = SubscriptionPlan::orderBy('name')->paginate(15);

        return view('management.subscription-plans', compact('plans'));
    }

    public function subscriptionPayments(): View
    {
        $payments = DB::table('subscription_payment_requests')
            ->join('tenants', 'tenants.id', '=', 'subscription_payment_requests.tenant_id')
            ->whereIn('subscription_payment_requests.tenant_id', $this->tenantIds())
            ->orderByDesc('subscription_payment_requests.id')
            ->select('subscription_payment_requests.*', 'tenants.name as tenant_name')
            ->paginate(20);

        return view('management.subscription-payments', compact('payments'));
    }

    public function reviewSubscriptionPayment(Request $request, int $paymentRequest): RedirectResponse
    {
        $validated = $request->validate([
            'decision' => ['required', 'in:approve,reject'],
            'review_note' => [
                'required_if:decision,reject',
                'nullable',
                'string',
                'max:2000',
            ],
        ]);
        $tenantIds = $this->tenantIds();

        DB::transaction(function () use ($paymentRequest, $validated, $tenantIds): void {
            $payment = DB::table('subscription_payment_requests')
                ->where('id', $paymentRequest)
                ->whereIn('tenant_id', $tenantIds)
                ->lockForUpdate()
                ->first();
            abort_unless($payment, 404);
            abort_if($payment->status !== 'pending', 409, 'Permintaan ini sudah ditinjau.');

            $reviewedAt = now();
            if ($validated['decision'] === 'approve') {
                $tenant = DB::table('tenants')->where('id', $payment->tenant_id)->lockForUpdate()->first();
                abort_unless($tenant, 404);

                $periodStart = $tenant->subscription_ends_at && Carbon::parse($tenant->subscription_ends_at)->isFuture()
                    ? Carbon::parse($tenant->subscription_ends_at)
                    : $reviewedAt->copy();
                $periodEnd = $payment->billing_period === 'monthly'
                    ? $periodStart->addMonthNoOverflow()
                    : $periodStart->addYearNoOverflow();

                DB::table('tenants')
                    ->where('id', $payment->tenant_id)
                    ->update([
                        'subscription_ends_at' => $periodEnd,
                        'updated_at' => $reviewedAt,
                    ]);
            }

            DB::table('subscription_payment_requests')
                ->where('id', $paymentRequest)
                ->update([
                    'status' => $validated['decision'] === 'approve' ? 'approved' : 'rejected',
                    'reviewed_by' => auth()->id(),
                    'reviewed_at' => $reviewedAt,
                    'review_note' => $validated['review_note'] ?? null,
                    'updated_at' => $reviewedAt,
                ]);
        });

        return back()->with(
            'success',
            $validated['decision'] === 'approve'
                ? 'Pembayaran disetujui dan masa langganan tenant diperpanjang.'
                : 'Permintaan pembayaran ditolak.'
        );
    }

    public function storeSubscriptionPlan(Request $request): RedirectResponse
    {
        SubscriptionPlan::create($this->validatedSubscriptionPlan($request));

        return back()->with('success', 'Paket langganan berhasil ditambahkan.');
    }

    public function updateSubscriptionPlan(
        Request $request,
        SubscriptionPlan $subscriptionPlan
    ): RedirectResponse {
        $subscriptionPlan->update($this->validatedSubscriptionPlan($request));

        return back()->with('success', 'Paket langganan berhasil diperbarui.');
    }

    private function validatedSubscriptionPlan(Request $request): array
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
            'price' => ['required', 'integer', 'min:0'],
            'billing_period' => ['required', 'in:monthly,yearly'],
            'features' => ['nullable', 'string', 'max:5000'],
        ]);

        $validated['features'] = array_values(array_filter(
            array_map('trim', preg_split('/\R/', $validated['features'] ?? '') ?: []),
            fn (string $feature) => $feature !== ''
        ));
        $validated['is_active'] = $request->boolean('is_active');

        return $validated;
    }
}
