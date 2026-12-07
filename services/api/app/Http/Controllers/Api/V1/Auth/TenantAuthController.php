<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\PersonalAccessToken;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class TenantAuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::with('tenant')
            ->where('email', $credentials['email'])
            ->first();

        if (!$user || !Hash::check($credentials['password'], $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Email atau password yang Anda masukkan salah. Silakan coba lagi.',
            ], 401);
        }

        if (!$this->isActive($user)) {
            return response()->json([
                'success' => false,
                'message' => 'Akun atau tenant tidak aktif.',
            ], 403);
        }

        if ($this->isSuperAdmin($user)) {
            // Super admin dapat memilih seluruh tenant/outlet.
        } elseif ($user->tenant_id) {
            $tenant = $user->tenant;
            if (!$tenant || !$this->isActive($tenant)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Akun atau tenant tidak aktif.',
                ], 403);
            }
        } elseif ($user->foodcourt_id) {
            if (!Schema::hasTable('foodcourts')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Akun foodcourt tidak memiliki data tenant.',
                ], 403);
            }

            $foodcourtActive = DB::table('foodcourts')
                ->where('id', $user->foodcourt_id)
                ->first();

            if (!$foodcourtActive) {
                return response()->json([
                    'success' => false,
                    'message' => 'Akun atau tenant tidak aktif.',
                ], 403);
            }

            $isActive = isset($foodcourtActive->is_active)
                ? (bool) $foodcourtActive->is_active
                : (($foodcourtActive->status ?? 'active') === 'active');

            if (!$isActive) {
                return response()->json([
                    'success' => false,
                    'message' => 'Akun atau tenant tidak aktif.',
                ], 403);
            }
        } elseif (!$this->isSuperAdmin($user)) {
            return response()->json([
                'success' => false,
                'message' => 'Akun belum ditautkan ke tenant atau foodcourt.',
            ], 403);
        }

        $token = $user->createToken('blesspos-api')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Login berhasil.',
            'data' => [
                'token' => $token,
                'token_type' => 'Bearer',
                'user' => $this->userData($user),
            ],
        ]);
    }

    public function user(Request $request): JsonResponse
    {
        $user = $request->user()->load('tenant');

        return response()->json([
            'success' => true,
            'data' => $this->userData($user),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $token = $request->user()->currentAccessToken();

        if ($token instanceof PersonalAccessToken) {
            $token->delete();
        }

        return response()->json([
            'success' => true,
            'message' => 'Logout berhasil.',
        ]);
    }

    private function isActive(Model $model): bool
    {
        $attributes = $model->getAttributes();

        if (array_key_exists('status', $attributes)) {
            return $model->getAttribute('status') === 'active';
        }

        return (bool) $model->getAttribute('is_active');
    }

    private function isSuperAdmin(User $user): bool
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

    private function userData(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'account_type' => $user->account_type,
            'phone' => $user->phone,
            'status' => $this->isActive($user) ? 'active' : 'inactive',
            'tenant' => $user->tenant ? [
                'id' => $user->tenant->id,
                'name' => $user->tenant->name,
                'slug' => $user->tenant->slug,
                'business_type' => $user->tenant->business_type,
                'status' => $this->isActive($user->tenant) ? 'active' : 'inactive',
            ] : null,
        ];
    }
}