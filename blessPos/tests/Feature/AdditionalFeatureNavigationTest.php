<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdditionalFeatureNavigationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_reach_additional_features_from_a_scrollable_navigation(): void
    {
        $this->seed();
        $admin = User::where('email', 'admin@blesspos.test')->firstOrFail();

        $response = $this->actingAs($admin)->get(route('dashboard'));

        $response->assertOk()
            ->assertSee('overflow-y-auto overscroll-contain', false)
            ->assertSee('Data Master')
            ->assertSee('Operasional')
            ->assertDontSee(route('pos.index'), false)
            ->assertSee(route('master.index'), false)
            ->assertSee('Voucher')
            ->assertSee('Program Loyalitas')
            ->assertSee('Gift Card')
            ->assertSee('Reservasi')
            ->assertSee(route('vouchers.index'), false)
            ->assertSee(route('loyalty.index'), false)
            ->assertSee(route('gift-cards.index'), false)
            ->assertSee(route('reservations.index'), false);
    }
}
