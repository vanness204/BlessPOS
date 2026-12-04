<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EmployeeController extends Controller
{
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
}
