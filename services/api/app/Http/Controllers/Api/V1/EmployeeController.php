<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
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
        $employees = DB::table('employees')
            ->where('tenant_id', $tenantId)
            ->where('outlet_id', $outlet)
            ->where('status', 'active')
            ->get(['id', 'employee_code', 'name', 'job_title', 'status'])
            ->map(fn ($employee) => [
                'id' => $employee->id,
                'code' => $employee->employee_code,
                'name' => $employee->name,
                'position' => $employee->job_title,
            ]);

        return response()->json(['success' => true, 'data' => $employees]);
    }

    public function verifyPin(Request $request, int $outlet, int $employee): JsonResponse
    {
        $validated = $request->validate(['pin' => ['required', 'digits:6']]);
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
}
