<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class SubscriptionController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $tenantId = $this->tenantId($request);
        abort_unless(Schema::hasTable('subscription_plans'), 503, 'Data paket langganan belum tersedia.');
        abort_unless(Schema::hasTable('subscription_payment_requests'), 503, 'Data pembayaran langganan belum tersedia. Jalankan migrasi API.');

        $plans = DB::table('subscription_plans')
            ->where('is_active', true)
            ->orderBy('price')
            ->get()
            ->map(fn (object $plan): array => [
                'id' => (int) $plan->id,
                'name' => $plan->name,
                'description' => $plan->description ?? null,
                'price' => (int) $plan->price,
                'billing_period' => $this->billingPeriod($plan),
            ]);

        $requests = DB::table('subscription_payment_requests')
            ->where('tenant_id', $tenantId)
            ->orderByDesc('id')
            ->limit(20)
            ->get([
                'id',
                'plan_name',
                'amount',
                'billing_period',
                'payment_method',
                'reference_number',
                'status',
                'review_note',
                'created_at',
                'reviewed_at',
            ]);

        $tenant = DB::table('tenants')->where('id', $tenantId)->first();
        $activePlan = DB::table('subscription_payment_requests')
            ->where('tenant_id', $tenantId)
            ->where('status', 'approved')
            ->orderByDesc('reviewed_at')
            ->first(['plan_name', 'billing_period']);
        $bank = config('services.subscription_payment');
        $bankConfigured = filled($bank['bank_name'] ?? null)
            && filled($bank['account_name'] ?? null)
            && filled($bank['account_number'] ?? null);

        return response()->json([
            'success' => true,
            'data' => [
                'plans' => $plans,
                'active_plan' => $activePlan,
                'subscription_ends_at' => $tenant->subscription_ends_at ?? null,
                'payment_methods' => [
                    'cash' => true,
                    'bank_transfer' => $bankConfigured,
                ],
                'bank_account' => $bankConfigured ? [
                    'bank_name' => $bank['bank_name'],
                    'account_name' => $bank['account_name'],
                    'account_number' => $bank['account_number'],
                ] : null,
                'requests' => $requests,
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $tenantId = $this->tenantId($request);
        $validated = $request->validate([
            'plan_id' => ['required', 'integer', 'min:1'],
            'payment_method' => ['required', 'in:cash,bank_transfer'],
            'reference_number' => [
                'required_if:payment_method,bank_transfer',
                'nullable',
                'string',
                'max:100',
            ],
        ]);

        if ($validated['payment_method'] === 'bank_transfer' && ! $this->bankTransferConfigured()) {
            throw ValidationException::withMessages([
                'payment_method' => 'Pembayaran transfer belum dikonfigurasi. Silakan pilih tunai.',
            ]);
        }

        abort_unless(Schema::hasTable('subscription_payment_requests'), 503, 'Data pembayaran langganan belum tersedia. Jalankan migrasi API.');

        $plan = DB::table('subscription_plans')
            ->where('id', $validated['plan_id'])
            ->where('is_active', true)
            ->first();
        abort_unless($plan, 404, 'Paket langganan tidak ditemukan atau tidak aktif.');

        $created = DB::transaction(function () use ($tenantId, $plan, $validated): object {
            DB::table('tenants')->where('id', $tenantId)->lockForUpdate()->first();
            $hasPendingRequest = DB::table('subscription_payment_requests')
                ->where('tenant_id', $tenantId)
                ->where('status', 'pending')
                ->exists();
            abort_if($hasPendingRequest, 409, 'Masih ada pembayaran yang menunggu verifikasi.');

            return (object) [
                'id' => DB::table('subscription_payment_requests')->insertGetId([
                    'tenant_id' => $tenantId,
                    'subscription_plan_id' => $plan->id,
                    'plan_name' => $plan->name,
                    'billing_period' => $this->billingPeriod($plan),
                    'amount' => $plan->price,
                    'payment_method' => $validated['payment_method'],
                    'reference_number' => $validated['reference_number'] ?? null,
                    'status' => 'pending',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]),
            ];
        });

        return response()->json([
            'success' => true,
            'message' => 'Permintaan pembayaran dikirim dan menunggu verifikasi admin.',
            'data' => [
                'id' => $created->id,
                'status' => 'pending',
            ],
        ], 201);
    }

    private function tenantId(Request $request): int
    {
        $user = $request->user();
        abort_unless(
            ($user->account_type ?? null) === 'tenant' && $user->tenant_id,
            403,
            'Fitur paket langganan hanya tersedia untuk akun pemilik tenant.'
        );

        return (int) $user->tenant_id;
    }

    private function billingPeriod(object $plan): string
    {
        $period = $plan->billing_period ?? $plan->billing_interval ?? 'yearly';

        return in_array($period, ['monthly', 'month'], true) ? 'monthly' : 'yearly';
    }

    private function bankTransferConfigured(): bool
    {
        $bank = config('services.subscription_payment');

        return filled($bank['bank_name'] ?? null)
            && filled($bank['account_name'] ?? null)
            && filled($bank['account_number'] ?? null);
    }
}
