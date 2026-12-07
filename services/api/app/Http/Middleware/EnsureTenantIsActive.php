<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;

class EnsureTenantIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Akun atau tenant tidak aktif.',
            ], 401);
        }

        $selectedTenantId = $request->header('X-Tenant-ID');
        if ($selectedTenantId !== null) {
            if (!ctype_digit($selectedTenantId)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Tenant yang dipilih tidak valid.',
                ], 403);
            }

            if (!$this->canAccessTenant($user, (int) $selectedTenantId)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Akses ke tenant yang dipilih ditolak.',
                ], 403);
            }

            $user->setAttribute('tenant_id', (int) $selectedTenantId);
            $user->unsetRelation('tenant');
        }

        if ($this->isSuperAdmin($user)) {
            return $next($request);
        }

        if ($this->isFoodcourtManager($user) && $user->foodcourt_id) {
            if (!Schema::hasTable('foodcourts')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Akun atau tenant tidak aktif.',
                ], 403);
            }

            $foodcourt = DB::table('foodcourts')->where('id', $user->foodcourt_id)->first();
            $active = $foodcourt
                ? (
                    Schema::hasColumn('foodcourts', 'is_active')
                        ? (bool) ($foodcourt->is_active ?? false)
                        : (($foodcourt->status ?? 'active') === 'active')
                )
                : false;

            if (!$active) {
                return response()->json([
                    'success' => false,
                    'message' => 'Akun atau tenant tidak aktif.',
                ], 403);
            }

            return $next($request);
        }

        if ($user->tenant_id) {
            $tenant = $user->tenant;
            if (!$tenant || !$this->isActive($tenant)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Akun atau tenant tidak aktif.',
                ], 403);
            }

            return $next($request);
        }

        return response()->json([
            'success' => false,
            'message' => 'Akun belum ditautkan ke tenant atau foodcourt.',
        ], 403);
    }

    private function isActive(object $tenant): bool
    {
        $attributes = $tenant->getAttributes();
        if (array_key_exists('status', $attributes)) {
            return $tenant->status === 'active';
        }

        return (bool) $tenant->is_active;
    }

    private function isSuperAdmin(object $user): bool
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

    private function isFoodcourtManager(object $user): bool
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

    private function canAccessTenant(object $user, int $tenantId): bool
    {
        if ($this->isSuperAdmin($user)) {
            return true;
        }

        if ($this->isFoodcourtManager($user) && $user->foodcourt_id) {
            $query = DB::table('tenants')
                ->where('id', $tenantId)
                ->where('foodcourt_id', $user->foodcourt_id)
                ->whereNull('deleted_at');

            if (DB::getSchemaBuilder()->hasColumn('tenants', 'is_active')) {
                $query->where('is_active', true);
            } elseif (DB::getSchemaBuilder()->hasColumn('tenants', 'status')) {
                $query->where('status', 'active');
            }

            return $query->exists();
        }

        $belongsToUser = (int) $user->tenant_id === $tenantId;
        if (
            !$belongsToUser
            && $user->email
            && DB::getSchemaBuilder()->hasColumn('tenants', 'email')
        ) {
            $belongsToUser = DB::table('tenants')
                ->where('id', $tenantId)
                ->whereRaw('LOWER(email) = ?', [mb_strtolower(trim($user->email))])
                ->exists();
        }

        if (! $belongsToUser) {
            return false;
        }

        $query = DB::table('tenants')
            ->where('id', $tenantId)
            ->whereNull('deleted_at');
        if (DB::getSchemaBuilder()->hasColumn('tenants', 'is_active')) {
            $query->where('is_active', true);
        } elseif (DB::getSchemaBuilder()->hasColumn('tenants', 'status')) {
            $query->where('status', 'active');
        }

        return $query->exists();
    }
}
