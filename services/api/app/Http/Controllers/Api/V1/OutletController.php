<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Outlet;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class OutletController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $tenantId = $request->user()->tenant_id;

        if (!Schema::hasTable('outlets')) {
            $tenant = DB::table('tenants')
                ->where('id', $tenantId)
                ->whereNull('deleted_at')
                ->first();

            abort_unless(
                $tenant && (bool) ($tenant->is_active ?? ($tenant->status === 'active')),
                403,
                'Tenant tidak aktif.'
            );
            $businessType = $tenant->business_type ?? null;

            return response()->json([
                'success' => true,
                'data' => [[
                    'id' => $tenant->id,
                    'name' => $tenant->name,
                    'code' => $tenant->slug,
                    'type' => $businessType ?: 'Outlet',
                    'category' => $businessType ?: 'Outlet',
                    'address' => $tenant->address ?? null,
                    'city' => $tenant->city ?? null,
                    'status' => 'active',
                ]],
            ]);
        }

        $outlets = Outlet::where('tenant_id', $tenantId)
            ->where('status', 'active')
            ->get(['id', 'name', 'code', 'type', 'category', 'address', 'city', 'status']);

        return response()->json(['success' => true, 'data' => $outlets]);
    }
}
