<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class EmployeeController extends Controller
{
    public function store(Request $request, int $outlet): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'job_title' => ['nullable', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'pin' => ['required', 'digits:6'],
        ]);
        $tenantId = $request->user()->tenant_id;

        if (!Schema::hasColumn('employees', 'outlet_id')) {
            $this->assertWebsiteOutlet($outlet, $tenantId);
            $id = DB::table('employees')->insertGetId([
                'tenant_id' => $tenantId,
                'name' => $validated['name'],
                'position' => $validated['job_title'] ?? null,
                'phone' => $validated['phone'] ?? null,
                'hire_date' => now()->toDateString(),
                'pin_hash' => Hash::make($validated['pin']),
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return response()->json([
                'success' => true,
                'data' => DB::table('employees')->where('id', $id)->first(['id', 'name', 'position']),
            ], 201);
        }

        abort_unless(
            DB::table('outlets')->where('id', $outlet)->where('tenant_id', $tenantId)->exists(),
            404,
            'Outlet tidak ditemukan.'
        );
        $id = DB::table('employees')->insertGetId([
            'tenant_id' => $tenantId,
            'outlet_id' => $outlet,
            'employee_code' => 'EMP-'.Str::upper(Str::random(8)),
            'name' => $validated['name'],
            'job_title' => $validated['job_title'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'email' => $validated['email'] ?? null,
            'pin_hash' => Hash::make($validated['pin']),
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $employee = DB::table('employees')->where('id', $id)->first([
            'id', 'employee_code as code', 'name', 'job_title as position', 'status',
        ]);

        return response()->json(['success' => true, 'data' => $employee], 201);
    }

    public function index(Request $request, int $outlet): JsonResponse
    {
        $tenantId = $request->user()->tenant_id;
        $managementView = $request->boolean('manage');

        if (!Schema::hasColumn('employees', 'outlet_id')) {
            $this->assertWebsiteOutlet($outlet, $tenantId);
            $query = DB::table('employees')
                ->where('tenant_id', $tenantId)
                ->orderBy('name');
            if (!$managementView) {
                $query->where('is_active', true)->whereNotNull('pin_hash');
            }
            $employees = $query
                ->get([
                    'id', 'name', 'position', 'phone', 'hire_date',
                    'is_active', 'pin_hash',
                ])
                ->map(fn ($employee) => [
                    'id' => $employee->id,
                    'name' => $employee->name,
                    'position' => $employee->position,
                    'phone' => $employee->phone,
                    'hire_date' => $employee->hire_date,
                    'is_active' => (bool) $employee->is_active,
                    'mobile_pin_enabled' => $employee->pin_hash !== null,
                ]);

            return response()->json(['success' => true, 'data' => $employees]);
        }

        $query = DB::table('employees')
            ->where('tenant_id', $tenantId)
            ->where('outlet_id', $outlet)
            ->orderBy('name');
        if (!$managementView) {
            $query->where('status', 'active')->whereNotNull('pin_hash');
        }
        $employees = $query
            ->get([
                'id', 'employee_code', 'name', 'job_title', 'phone', 'email',
                'status', 'pin_hash',
            ])
            ->map(fn ($employee) => [
                'id' => $employee->id,
                'code' => $employee->employee_code,
                'name' => $employee->name,
                'position' => $employee->job_title,
                'phone' => $employee->phone,
                'email' => $employee->email,
                'is_active' => $employee->status === 'active',
                'mobile_pin_enabled' => $employee->pin_hash !== null,
            ]);

        return response()->json(['success' => true, 'data' => $employees]);
    }

    public function updateStatus(Request $request, int $outlet, int $employee): JsonResponse
    {
        $validated = $request->validate(['is_active' => ['required', 'boolean']]);
        $tenantId = (int) $request->user()->tenant_id;
        $isActive = (bool) $validated['is_active'];

        if (!Schema::hasColumn('employees', 'outlet_id')) {
            $this->assertWebsiteOutlet($outlet, $tenantId);
            abort_unless(
                Schema::hasColumn('employees', 'is_active'),
                501,
                'Status aktif karyawan belum tersedia pada website.'
            );
            $employeeExists = DB::table('employees')
                ->where('id', $employee)
                ->where('tenant_id', $tenantId)
                ->exists();
            abort_unless($employeeExists, 404, 'Karyawan tidak ditemukan.');
            $updates = ['is_active' => $isActive];
        } else {
            abort_unless(
                DB::table('outlets')->where('id', $outlet)->where('tenant_id', $tenantId)->exists(),
                404,
                'Outlet tidak ditemukan.'
            );
            abort_unless(
                Schema::hasColumn('employees', 'status'),
                501,
                'Status aktif karyawan belum tersedia pada database.'
            );
            $employeeExists = DB::table('employees')
                ->where('id', $employee)
                ->where('tenant_id', $tenantId)
                ->where('outlet_id', $outlet)
                ->exists();
            abort_unless($employeeExists, 404, 'Karyawan tidak ditemukan.');
            $updates = ['status' => $isActive ? 'active' : 'inactive'];
        }

        if (Schema::hasColumn('employees', 'updated_at')) {
            $updates['updated_at'] = now();
        }
        DB::table('employees')->where('id', $employee)->update($updates);

        return response()->json([
            'success' => true,
            'data' => ['id' => $employee, 'is_active' => $isActive],
        ]);
    }

    public function verifyPin(Request $request, int $outlet, int $employee): JsonResponse
    {
        $validated = $request->validate(['pin' => ['required', 'digits:6']]);

        if (!Schema::hasColumn('employees', 'outlet_id')) {
            $this->assertWebsiteOutlet($outlet, $request->user()->tenant_id);
            $employeeRow = DB::table('employees')
                ->where('id', $employee)
                ->where('tenant_id', $request->user()->tenant_id)
                ->where('is_active', true)
                ->first();

            if (!$employeeRow || !$employeeRow->pin_hash || !Hash::check($validated['pin'], $employeeRow->pin_hash)) {
                throw ValidationException::withMessages(['pin' => 'PIN karyawan tidak valid.']);
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'id' => $employeeRow->id,
                    'name' => $employeeRow->name,
                    'position' => $employeeRow->position,
                ],
            ]);
        }

        $employeeRow = DB::table('employees')
            ->where('id', $employee)
            ->where('outlet_id', $outlet)
            ->where('tenant_id', $request->user()->tenant_id)
            ->where('status', 'active')
            ->first();

        if (!$employeeRow || !$employeeRow->pin_hash || !Hash::check($validated['pin'], $employeeRow->pin_hash)) {
            throw ValidationException::withMessages(['pin' => 'PIN karyawan tidak valid.']);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $employeeRow->id,
                'name' => $employeeRow->name,
                'position' => $employeeRow->job_title,
            ],
        ]);
    }

    private function assertWebsiteOutlet(int $outlet, int $tenantId): void
    {
        abort_unless($outlet === $tenantId, 404, 'Outlet tidak ditemukan.');
    }
}
