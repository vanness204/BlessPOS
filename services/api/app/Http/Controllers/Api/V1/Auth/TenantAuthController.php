<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Laravel\Sanctum\PersonalAccessToken;

class TenantAuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'identifier' => ['required_without:email', 'nullable', 'string', 'max:255'],
            'email' => ['required_without:identifier', 'nullable', 'string', 'max:255'],
            'password' => ['required', 'string'],
        ]);
        $identifier = Str::lower($validated['identifier'] ?? $validated['email']);

        $userQuery = User::with('tenant')->where('email', $identifier);
        if (Schema::hasColumn('users', 'username')) {
            $userQuery->orWhere('username', $identifier);
        }
        $user = $userQuery->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Username/email atau password yang Anda masukkan salah. Silakan coba lagi.',
            ], 401);
        }

        if (! $this->isActive($user)) {
            return response()->json([
                'success' => false,
                'message' => 'Akun atau tenant tidak aktif.',
            ], 403);
        }

        if ($this->isSuperAdmin($user)) {
            // Super admin dapat memilih seluruh tenant/outlet.
        } elseif ($user->tenant_id) {
            $tenant = $user->tenant;
            if (! $tenant || ! $this->isActive($tenant)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Akun atau tenant tidak aktif.',
                ], 403);
            }
        } elseif ($user->foodcourt_id) {
            if (! Schema::hasTable('foodcourts')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Akun foodcourt tidak memiliki data tenant.',
                ], 403);
            }

            $foodcourtActive = DB::table('foodcourts')
                ->where('id', $user->foodcourt_id)
                ->first();

            if (! $foodcourtActive) {
                return response()->json([
                    'success' => false,
                    'message' => 'Akun atau tenant tidak aktif.',
                ], 403);
            }

            $isActive = isset($foodcourtActive->is_active)
                ? (bool) $foodcourtActive->is_active
                : (($foodcourtActive->status ?? 'active') === 'active');

            if (! $isActive) {
                return response()->json([
                    'success' => false,
                    'message' => 'Akun atau tenant tidak aktif.',
                ], 403);
            }
        } elseif (! $this->isSuperAdmin($user)) {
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

    public function updateUser(Request $request): JsonResponse
    {
        $user = $request->user();
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->getKey()),
            ],
            'phone' => ['nullable', 'string', 'max:30'],
            'avatar' => ['nullable', 'image', 'max:2048'],
            'remove_avatar' => ['nullable', 'boolean'],
        ]);

        $changesAvatar = $request->hasFile('avatar') || $request->boolean('remove_avatar');
        if ($changesAvatar && ! Schema::hasColumn('users', 'avatar_path')) {
            abort(503, 'Kolom foto profil belum tersedia. Jalankan migrasi website terlebih dahulu.');
        }
        if (
            filled($validated['phone'] ?? null) &&
            ! Schema::hasColumn('users', 'phone')
        ) {
            abort(503, 'Kolom nomor telepon belum tersedia. Jalankan migrasi profil website terlebih dahulu.');
        }

        $storage = $changesAvatar ? Storage::disk('website_public') : null;
        $previousAvatarPath = $user->getAttribute('avatar_path');
        $newAvatarPath = $request->hasFile('avatar')
            ? $request->file('avatar')->store('avatars', 'website_public')
            : null;

        $user->name = $validated['name'];
        if ($user->email !== $validated['email']) {
            $user->email = $validated['email'];
            $user->email_verified_at = null;
        }
        if (Schema::hasColumn('users', 'phone')) {
            $user->phone = $validated['phone'] ?? null;
        }

        if ($newAvatarPath !== null) {
            $user->setAttribute('avatar_path', $newAvatarPath);
        } elseif ($request->boolean('remove_avatar')) {
            $user->setAttribute('avatar_path', null);
        }

        $user->save();

        if (
            $storage !== null &&
            $previousAvatarPath &&
            ($newAvatarPath !== null || $request->boolean('remove_avatar'))
        ) {
            $storage->delete($previousAvatarPath);
        }

        $user->load('tenant');

        return response()->json([
            'success' => true,
            'message' => 'Profil berhasil diperbarui.',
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

        if (! $user->role_id || ! Schema::hasTable('roles')) {
            return false;
        }

        return DB::table('roles')
            ->where('id', $user->role_id)
            ->where('slug', 'bless-pos-super-admin')
            ->exists();
    }

    private function userData(User $user): array
    {
        $avatarPath = $user->getAttribute('avatar_path');
        $websiteUrl = rtrim(
            (string) (config('services.website_url') ?: config('app.url')),
            '/'
        );

        return [
            'id' => $user->id,
            'name' => $user->name,
            'username' => $user->username,
            'email' => $user->email,
            'account_type' => $user->account_type,
            'phone' => $user->phone,
            'avatar_url' => is_string($avatarPath) && $avatarPath !== ''
                ? $websiteUrl.'/storage/'.ltrim($avatarPath, '/')
                : null,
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
