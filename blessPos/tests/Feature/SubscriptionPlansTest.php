<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SubscriptionPlansTest extends TestCase
{
    use RefreshDatabase;

    public function test_admins_can_create_and_update_global_subscription_plans(): void
    {
        $this->seed();
        $superAdmin = User::where('email', 'admin@blesspos.test')->firstOrFail();
        $this->actingAs($superAdmin)
            ->get('/subscription-plans')
            ->assertOk()
            ->assertSee('Paket Langganan')
            ->assertSee('Bless POS All in One');

        $this->post('/subscription-plans', [
            'name' => 'Paket Bulanan',
            'description' => 'Paket untuk tenant baru.',
            'price' => 150000,
            'billing_period' => 'monthly',
            'features' => "Kasir POS\nLaporan",
            'is_active' => 1,
        ])->assertRedirect();

        $plan = SubscriptionPlan::where('name', 'Paket Bulanan')->firstOrFail();
        $this->assertSame(['Kasir POS', 'Laporan'], $plan->features);
        $this->get('/subscription')
            ->assertOk()
            ->assertSee('Paket Bulanan')
            ->assertSee('150.000');

        $foodcourtAdmin = User::create([
            'name' => 'Admin Foodcourt',
            'email' => 'foodcourt-admin@blesspos.test',
            'password' => 'password',
            'role_id' => Role::where('slug', 'foodcourt-owner-admin')->value('id'),
            'foodcourt_id' => $superAdmin->foodcourt_id,
            'is_active' => true,
        ]);
        $this->actingAs($foodcourtAdmin)
            ->put('/subscription-plans/'.$plan->id, [
                'name' => 'Paket Bulanan Plus',
                'description' => 'Paket diperbarui.',
                'price' => 200000,
                'billing_period' => 'monthly',
                'features' => "Kasir POS\nLaporan\nDukungan",
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('subscription_plans', [
            'id' => $plan->id,
            'name' => 'Paket Bulanan Plus',
            'price' => 200000,
            'is_active' => false,
        ]);
        $this->get('/subscription')
            ->assertOk()
            ->assertDontSee('Paket Bulanan Plus');
    }

    public function test_tenant_owner_cannot_manage_global_subscription_plans(): void
    {
        $this->seed();
        $tenantOwner = User::where('email', 'tenant@blesspos.test')->firstOrFail();

        $this->actingAs($tenantOwner)
            ->get('/subscription-plans')
            ->assertForbidden();
    }

    public function test_tenant_owner_has_a_clear_payment_menu_and_admin_has_verification_menu(): void
    {
        $this->seed();
        $tenantOwner = User::where('email', 'tenant@blesspos.test')->firstOrFail();
        $admin = User::where('email', 'admin@blesspos.test')->firstOrFail();

        $this->actingAs($tenantOwner)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Pembayaran Paket')
            ->assertSee('Status Langganan')
            ->assertSee('Bless POS')
            ->assertSee('/subscription"', false);

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Status Langganan')
            ->assertDontSee('Bless POS Langganan')
            ->assertDontSee('Lihat Paket →')
            ->assertDontSee('/subscription"', false)
            ->assertSee('Verifikasi Pembayaran')
            ->assertSee(route('subscription-payments.index'), false);
    }

    public function test_tenant_can_request_payment_and_admin_approval_activates_the_subscription(): void
    {
        $this->seed();
        config(['services.subscription_payment' => [
            'bank_name' => 'Bank Demo',
            'account_name' => 'Bless POS',
            'account_number' => '1234567890',
        ]]);
        $tenantOwner = User::where('email', 'tenant@blesspos.test')->firstOrFail();
        $plan = SubscriptionPlan::firstOrFail();

        $this->actingAs($tenantOwner)
            ->post('/subscription/checkout', [
                'plan_id' => $plan->id,
                'payment_method' => 'bank_transfer',
                'reference_number' => 'TRF-12345',
            ])
            ->assertRedirect(route('subscription.index'));

        $this->assertDatabaseHas('subscription_payment_requests', [
            'tenant_id' => $tenantOwner->tenant_id,
            'subscription_plan_id' => $plan->id,
            'payment_method' => 'bank_transfer',
            'reference_number' => 'TRF-12345',
            'status' => 'pending',
        ]);
        $paymentRequestId = (int) DB::table('subscription_payment_requests')
            ->where('tenant_id', $tenantOwner->tenant_id)
            ->value('id');

        $admin = User::where('email', 'admin@blesspos.test')->firstOrFail();
        $this->actingAs($admin)
            ->get('/subscription-payments')
            ->assertOk()
            ->assertSee('TRF-12345')
            ->assertSee('Tenant Demo');

        $this->patch('/subscription-payments/'.$paymentRequestId.'/review', [
            'decision' => 'approve',
            'review_note' => 'Transfer sudah diterima.',
        ])->assertRedirect();

        $this->assertDatabaseHas('subscription_payment_requests', [
            'id' => $paymentRequestId,
            'status' => 'approved',
            'review_note' => 'Transfer sudah diterima.',
        ]);
        $tenant = DB::table('tenants')
            ->where('id', $tenantOwner->tenant_id)
            ->first();
        $this->assertTrue(Carbon::parse($tenant->subscription_ends_at)->isFuture());

        $this->actingAs($tenantOwner)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee("Paket {$plan->name} aktif")
            ->assertSee(Carbon::parse($tenant->subscription_ends_at)->format('d M Y'))
            ->assertDontSee('Belum ada paket aktif');
    }

    public function test_pending_payment_request_prevents_duplicate_requests_and_can_be_rejected(): void
    {
        $this->seed();
        $tenantOwner = User::where('email', 'tenant@blesspos.test')->firstOrFail();
        $plan = SubscriptionPlan::firstOrFail();
        $this->actingAs($tenantOwner);

        $this->post('/subscription/checkout', [
            'plan_id' => $plan->id,
            'payment_method' => 'cash',
        ])->assertRedirect(route('subscription.index'));
        $subscriptionPage = $this->get(route('subscription.index'))->assertOk();
        $this->assertSame(
            1,
            substr_count(
                $subscriptionPage->getContent(),
                'Permintaan pembayaran berhasil dikirim dan menunggu verifikasi admin.'
            )
        );

        $this->from('/subscription/checkout')
            ->post('/subscription/checkout', [
                'plan_id' => $plan->id,
                'payment_method' => 'cash',
            ])
            ->assertStatus(409);

        $paymentRequestId = (int) DB::table('subscription_payment_requests')
            ->where('tenant_id', $tenantOwner->tenant_id)
            ->value('id');
        $admin = User::where('email', 'admin@blesspos.test')->firstOrFail();

        $this->actingAs($admin)
            ->patch('/subscription-payments/'.$paymentRequestId.'/review', [
                'decision' => 'reject',
                'review_note' => 'Pembayaran tunai belum diterima.',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('subscription_payment_requests', [
            'id' => $paymentRequestId,
            'status' => 'rejected',
        ]);
    }
}
