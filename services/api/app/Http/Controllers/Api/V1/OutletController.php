<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Outlet;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OutletController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $tenantId = $request->user()->tenant_id;
        $outlets = Outlet::where('tenant_id', $tenantId)
            ->where('status', 'active')
            ->get(['id', 'name', 'code', 'type', 'category', 'address', 'city', 'status']);

        return response()->json(['success' => true, 'data' => $outlets]);
    }
}
