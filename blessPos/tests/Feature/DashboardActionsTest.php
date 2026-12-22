<?php

namespace Tests\Feature;

use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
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
            ->assertSee('Buka Riwayat Transaksi')
            ->assertSee('from-indigo-700 via-violet-700 to-fuchsia-700')
            ->assertSee('from-violet-600 to-indigo-700');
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

    public function test_settings_page_displays_the_current_username_as_read_only(): void
    {
        $this->seed();
        $user = User::where('email', 'tenant@blesspos.test')->firstOrFail();
        $user->username = 'admin-kedai';
        $user->save();

        $this->actingAs($user)
            ->get('/settings')
            ->assertOk()
            ->assertSee('Username')
            ->assertSee('admin-kedai')
            ->assertSee('readonly', false);
    }

    public function test_subscription_checkout_offers_cash_without_claiming_payment_was_processed(): void
    {
        $this->seed();
        $user = User::where('email', 'tenant@blesspos.test')->firstOrFail();
        config()->set('services.subscription_payment', [
            'bank_name' => null,
            'account_name' => null,
            'account_number' => null,
        ]);

        $this->actingAs($user)
            ->get('/subscription/checkout')
            ->assertOk()
            ->assertSee('Pembayaran Paket')
            ->assertSee('Rp 2.500.000')
            ->assertSee('Tunai')
            ->assertSee('Admin akan memeriksa transfer atau menerima pembayaran tunai')
            ->assertDontSee('value="bank_transfer"');

        $this->from('/subscription/checkout')
            ->post('/subscription/checkout', [
                'plan_id' => 1,
                'payment_method' => 'bank_transfer',
                'reference_number' => 'TRF-12345',
            ])
            ->assertRedirect('/subscription/checkout')
            ->assertSessionHasErrors('payment_method');
        $this->assertDatabaseCount('subscription_payment_requests', 0);
    }

    public function test_reservations_loyalty_programs_and_gift_cards_can_be_created_from_their_pages(): void
    {
        $this->seed();
        $user = User::where('email', 'tenant@blesspos.test')->firstOrFail();
        $this->actingAs($user);

        $this->post('/reservations', [
            'customer_name' => 'Tamu Web',
            'customer_phone' => '08123456789',
            'reservation_at' => '2026-12-10T18:30',
            'guest_count' => 3,
            'notes' => 'Meja dekat jendela',
        ])->assertRedirect();
        $this->assertDatabaseHas('reservations', [
            'tenant_id' => $user->tenant_id,
            'customer_name' => 'Tamu Web',
            'reservation_at' => '2026-12-10 18:30:00',
            'guest_count' => 3,
            'status' => 'pending',
        ]);
        $this->get('/reservations')->assertOk()->assertSee('Tamu Web');

        $this->post('/loyalty', [
            'name' => 'Poin Web',
            'spend_amount' => 10000,
            'points_earned' => 2,
            'reward_points' => 100,
            'reward_amount' => 10000,
        ])->assertRedirect();
        $this->assertDatabaseHas('loyalty_programs', [
            'tenant_id' => $user->tenant_id,
            'name' => 'Poin Web',
            'points_earned' => 2,
        ]);
        $this->get('/loyalty')->assertOk()->assertSee('Poin Web');

        $this->post('/gift-cards', [
            'recipient_name' => 'Penerima Web',
            'initial_balance' => 50000,
        ])->assertRedirect();
        $this->assertDatabaseHas('gift_cards', [
            'tenant_id' => $user->tenant_id,
            'recipient_name' => 'Penerima Web',
            'initial_balance' => 50000,
            'balance' => 50000,
            'status' => 'active',
        ]);
        $giftCardCode = DB::table('gift_cards')
            ->where('tenant_id', $user->tenant_id)
            ->value('code');
        $giftCardId = DB::table('gift_cards')
            ->where('tenant_id', $user->tenant_id)
            ->value('id');
        $this->assertStringStartsWith('GC-', $giftCardCode);
        $this->get('/gift-cards')->assertOk()->assertSee($giftCardCode);

        $this->post(route('gift-cards.redeem', $giftCardId), ['amount' => 10000])
            ->assertRedirect()
            ->assertSessionHas('success', 'Saldo gift card berhasil ditukarkan.');
        $this->assertDatabaseHas('gift_cards', [
            'id' => $giftCardId,
            'balance' => 40000,
            'status' => 'active',
        ]);
        $this->assertDatabaseHas('gift_card_transactions', [
            'gift_card_id' => $giftCardId,
            'amount' => 10000,
            'cashier_id' => $user->id,
        ]);
        $this->post(route('gift-cards.redeem', $giftCardId), ['amount' => 50000])
            ->assertStatus(422);
        $this->post(route('gift-cards.redeem', $giftCardId), ['amount' => 40000])
            ->assertRedirect();
        $this->assertDatabaseHas('gift_cards', [
            'id' => $giftCardId,
            'balance' => 0,
            'status' => 'redeemed',
        ]);
    }

    public function test_admin_can_add_an_employee_to_a_selected_tenant(): void
    {
        $this->seed();
        $admin = User::where('email', 'admin@blesspos.test')->firstOrFail();
        $tenantId = DB::table('tenants')
            ->where('foodcourt_id', $admin->foodcourt_id)
            ->value('id');

        $this->actingAs($admin)
            ->get('/employees')
            ->assertOk()
            ->assertSee('Pilih tenant')
            ->assertSee('Tenant Demo');

        $this->post('/employees', [
            'tenant_id' => $tenantId,
            'name' => 'Karyawan Admin',
            'position' => 'Kasir',
            'phone' => '08123456789',
            'hire_date' => '2026-12-07',
        ])->assertRedirect();

        $this->assertDatabaseHas('employees', [
            'tenant_id' => $tenantId,
            'name' => 'Karyawan Admin',
            'position' => 'Kasir',
        ]);
        $this->get('/employees')->assertOk()->assertSee('Karyawan Admin');
    }

    public function test_employee_mobile_pin_is_hashed_and_can_be_set_for_an_existing_employee(): void
    {
        $this->seed();
        $user = User::where('email', 'tenant@blesspos.test')->firstOrFail();
        $employee = \App\Models\Employee::create([
            'tenant_id' => $user->tenant_id,
            'name' => 'Karyawan PIN',
            'position' => 'Kasir',
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->put(route('employees.mobile-pin', $employee), ['mobile_pin' => '482615'])
            ->assertRedirect();

        $storedHash = DB::table('employees')->where('id', $employee->id)->value('pin_hash');
        $this->assertNotSame('482615', $storedHash);
        $this->assertTrue(Hash::check('482615', $storedHash));
    }

    public function test_employee_creation_reports_a_missing_tenant_for_the_current_user(): void
    {
        $this->seed();
        $user = User::factory()->make(['tenant_id' => 999999]);

        $this->actingAs($user)
            ->from('/employees')
            ->post('/employees', [
                'name' => 'Karyawan Tanpa Tenant',
                'position' => 'Kasir',
            ])
            ->assertRedirect('/employees')
            ->assertSessionHasErrors([
                'tenant_id' => 'Tenant pada akun ini tidak ditemukan. Hubungi administrator untuk memperbaiki penetapan tenant akun.',
            ]);

        $this->assertDatabaseMissing('employees', [
            'name' => 'Karyawan Tanpa Tenant',
        ]);
    }

    public function test_subscription_checkout_does_not_offer_simulated_payments(): void
    {
        $this->seed();
        $user = User::where('email', 'tenant@blesspos.test')->firstOrFail();
        $this->actingAs($user)
            ->get('/subscription/checkout')
            ->assertOk()
            ->assertSee('Tunai')
            ->assertDontSee('Simulasikan Berhasil')
            ->assertDontSee('Simulasikan Gagal');

        $this->post('/subscription/checkout/simulate', ['outcome' => 'success'])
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
