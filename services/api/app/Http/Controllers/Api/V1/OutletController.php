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
        $user = $request->user();
        $tenantIds = $this->accessibleTenantIds($user);

        if (!Schema::hasTable('outlets')) {
            $tenantQuery = DB::table('tenants')
                ->whereNull('deleted_at');

            if ($tenantIds !== null) {
                $tenantQuery->whereIn('id', $tenantIds);
            }

            if (DB::getSchemaBuilder()->hasColumn('tenants', 'is_active')) {
                $tenantQuery->where('is_active', true);
            } elseif (DB::getSchemaBuilder()->hasColumn('tenants', 'status')) {
                $tenantQuery->where('status', 'active');
            }

            $tenants = $tenantQuery->orderBy('name')->get();

            $outlets = $tenants->map(function ($tenant) {
                $businessType = $tenant->business_type
                    ?? $tenant->category
                    ?? 'Outlet';

                return [
                    'id' => $tenant->id,
                    'tenant_id' => $tenant->id,
                    'name' => $tenant->name,
                    'code' => $tenant->slug,
                    'type' => $businessType ?: 'Outlet',
                    'category' => $businessType ?: 'Outlet',
                    'address' => $tenant->address ?? null,
                    'city' => $tenant->city ?? null,
                    'status' => 'active',
                ];
            })->all();

            return response()->json(['success' => true, 'data' => $outlets]);
        }

        $outletQuery = Outlet::query()
            ->where('status', 'active')
            ->select(['id', 'tenant_id', 'name', 'code', 'type', 'category', 'address', 'city', 'status']);

        if ($tenantIds !== null) {
            $outletQuery->whereIn('tenant_id', $tenantIds);
        }

        $outlets = $outletQuery
            ->orderBy('name')
            ->get();

        return response()->json(['success' => true, 'data' => $outlets]);
    }

    public function foodcourts(Request $request): JsonResponse
    {
        if (!Schema::hasTable('foodcourts')) {
            abort(501, 'Data foodcourt belum tersedia pada database website.');
        }

        $user = $request->user();
        $query = DB::table('foodcourts');
        if (Schema::hasColumn('foodcourts', 'deleted_at')) {
            $query->whereNull('deleted_at');
        }
        if (DB::getSchemaBuilder()->hasColumn('foodcourts', 'is_active')) {
            $query->where('is_active', true);
        } elseif (DB::getSchemaBuilder()->hasColumn('foodcourts', 'status')) {
            $query->where('status', 'active');
        }

        if (!$this->isSuperAdmin($user)) {
            $foodcourtId = $this->isFoodcourtManager($user)
                ? $user->foodcourt_id
                : null;

            if (
                !$foodcourtId
                && $user->tenant_id
                && DB::getSchemaBuilder()->hasColumn('tenants', 'foodcourt_id')
            ) {
                $foodcourtId = DB::table('tenants')
                    ->where('id', $user->tenant_id)
                    ->value('foodcourt_id');
            }

            if (!$foodcourtId) {
                return response()->json(['success' => true, 'data' => []]);
            }

            $query->where('id', $foodcourtId);
        }

        return response()->json([
            'success' => true,
            'data' => $query->orderBy('name')->get(['id', 'name']),
        ]);
    }

    private function accessibleTenantIds($user): ?array
    {
        if ($this->isSuperAdmin($user)) {
            return null;
        }

        if ($this->isFoodcourtManager($user) && $user->foodcourt_id) {
            return DB::table('tenants')
                ->where('foodcourt_id', $user->foodcourt_id)
                ->whereNull('deleted_at')
                ->when(
                    DB::getSchemaBuilder()->hasColumn('tenants', 'is_active'),
                    fn ($query) => $query->where('is_active', true)
                )
                ->when(
                    !DB::getSchemaBuilder()->hasColumn('tenants', 'is_active')
                        && DB::getSchemaBuilder()->hasColumn('tenants', 'status'),
                    fn ($query) => $query->where('status', 'active')
                )
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();
        }

        if ($user->tenant_id) {
            $query = DB::table('tenants')
                ->whereNull('deleted_at')
                ->where(function ($query) use ($user) {
                    $query->where('id', $user->tenant_id);

                    if ($user->email && DB::getSchemaBuilder()->hasColumn('tenants', 'email')) {
                        $query->orWhereRaw('LOWER(email) = ?', [mb_strtolower(trim($user->email))]);
                    }
                });

            if (DB::getSchemaBuilder()->hasColumn('tenants', 'is_active')) {
                $query->where('is_active', true);
            } elseif (DB::getSchemaBuilder()->hasColumn('tenants', 'status')) {
                $query->where('status', 'active');
            }

            return $query->pluck('id')->map(fn ($id) => (int) $id)->all();
        }

        if ($user->foodcourt_id && Schema::hasTable('tenants')) {
            $query = DB::table('tenants')
                ->where('foodcourt_id', $user->foodcourt_id)
                ->whereNull('deleted_at');

            if (DB::getSchemaBuilder()->hasColumn('tenants', 'is_active')) {
                $query->where('is_active', true);
            } elseif (DB::getSchemaBuilder()->hasColumn('tenants', 'status')) {
                $query->where('status', 'active');
            }

            return $query->pluck('id')->map(fn ($id) => (int) $id)->all();
        }

        return null;
    }

    private function isFoodcourtManager($user): bool
    {
        if (($user->account_type ?? null) === 'foodcourt_admin') {
            return true;
        }

        return $user->role_id
            && Schema::hasTable('roles')
            && DB::table('roles')
                ->where('id', $user->role_id)
                ->where('slug', 'foodcourt-owner-admin')
                ->exists();
    }

    private function isSuperAdmin($user): bool
    {
        if (($user->account_type ?? null) === 'super_admin') {
            return true;
        }

        if (!$user->role_id || !Schema::hasTable('roles')) {
            return false;
        }

        return DB::table('roles')
            ->where('id', $user->role_id)
            ->where('slug', 'bless-pos-super-admin')
            ->exists();
    }
}
