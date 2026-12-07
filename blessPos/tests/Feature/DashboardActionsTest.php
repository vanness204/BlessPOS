<?php

namespace Tests\Feature;

use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class DashboardActionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_date_range_filters_summary_and_recent_activity(): void
    {
        $this->seed();
        $user = User::where('email', 'tenant@blesspos.test')->firstOrFail();
        $tenantId = $user->tenant_id;

        $inside = Transaction::create([
            'tenant_id' => $tenantId,
            'cashier_id' => $user->id,
            'invoice_number' => 'INV-IN-RANGE',
            'subtotal' => 10000,
            'total' => 10000,
            'paid_amount' => 10000,
            'payment_method' => 'cash',
            'status' => 'completed',
        ]);
        $inside->forceFill(['created_at' => Carbon::parse('2026-12-03 12:00:00')])->save();
        TransactionItem::create([
            'transaction_id' => $inside->id,
            'product_name' => 'Produk Dalam Periode',
            'quantity' => 1,
            'unit_price' => 10000,
            'subtotal' => 10000,
        ]);

        $outside = Transaction::create([
            'tenant_id' => $tenantId,
            'cashier_id' => $user->id,
            'invoice_number' => 'INV-OUT-RANGE',
            'subtotal' => 50000,
            'total' => 50000,
            'paid_amount' => 50000,
            'payment_method' => 'cash',
            'status' => 'completed',
        ]);
        $outside->forceFill(['created_at' => Carbon::parse('2026-12-06 12:00:00')])->save();

        $this->actingAs($user)
            ->get('/dashboard?from=2026-12-01&to=2026-12-05&period=7')
            ->assertOk()
            ->assertSee('value="2026-12-01"', false)
            ->assertSee('value="2026-12-05"', false)
            ->assertSee('INV-IN-RANGE')
            ->assertDontSee('INV-OUT-RANGE')
            ->assertSee('Buka Riwayat Transaksi');
    }

    public function test_subscription_page_displays_the_available_plan(): void
    {
        $this->seed();
        $user = User::where('email', 'tenant@blesspos.test')->firstOrFail();

        $this->actingAs($user)
            ->get('/subscription')
            ->assertOk()
            ->assertSee('Bless POS All in One')
            ->assertSee('2.500.000')
            ->assertSee(route('subscription.checkout'), false)
            ->assertDontSee('Hubungi Admin');
    }

    public function test_subscription_selection_opens_checkout_without_claiming_payment_was_processed(): void
    {
        $this->seed();
        $user = User::where('email', 'tenant@blesspos.test')->firstOrFail();
        config()->set('services.blesspos_subscription_payment_mode', 'disabled');

        $this->actingAs($user)
            ->get('/subscription/checkout')
            ->assertOk()
            ->assertSee('Pembayaran Paket')
            ->assertSee('Rp 2.500.000')
            ->assertSee('Metode pembayaran belum tersedia')
            ->assertSee('belum ada transaksi atau tagihan yang diproses');
    }

    public function test_subscription_checkout_can_simulate_success_and_failure_in_testing_mode(): void
    {
        $this->seed();
        $user = User::where('email', 'tenant@blesspos.test')->firstOrFail();
        config()->set('services.blesspos_subscription_payment_mode', 'demo');

        $this->actingAs($user)
            ->get('/subscription/checkout')
            ->assertOk()
            ->assertSee('Mode simulasi pembayaran aktif')
            ->assertSee('Simulasikan Berhasil')
            ->assertSee('Simulasikan Gagal');

        $this->post('/subscription/checkout/simulate', ['outcome' => 'success'])
            ->assertRedirect(route('subscription.checkout'));
        $this->get('/subscription/checkout')
            ->assertOk()
            ->assertSee('Simulasi pembayaran berhasil')
            ->assertSee('langganan tidak diaktifkan');

        $this->post('/subscription/checkout/simulate', ['outcome' => 'failed'])
            ->assertRedirect(route('subscription.checkout'));
        $this->get('/subscription/checkout')
            ->assertOk()
            ->assertSee('Simulasi pembayaran gagal')
            ->assertSee('langganan tidak diaktifkan');
    }

    public function test_demo_subscription_payment_is_unavailable_outside_local_or_testing(): void
    {
        $this->seed();
        $user = User::where('email', 'tenant@blesspos.test')->firstOrFail();
        config()->set('services.blesspos_subscription_payment_mode', 'demo');
        $this->app->detectEnvironment(static fn () => 'production');

        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\PreventRequestForgery::class);
        $this->actingAs($user)
            ->post('/subscription/checkout/simulate', ['outcome' => 'success'])
            ->assertNotFound();
    }

    public function test_profile_and_settings_pages_link_back_to_dashboard(): void
    {
        $this->seed();
        $user = User::where('email', 'tenant@blesspos.test')->firstOrFail();
        $this->actingAs($user);

        $this->get('/profile')
            ->assertOk()
            ->assertSee('Kembali ke Dashboard')
            ->assertSee('href="'.route('dashboard').'"', false);

        $this->get('/settings')
            ->assertOk()
            ->assertSee('Kembali ke Dashboard')
            ->assertSee('href="'.route('dashboard').'"', false);
    }
}
