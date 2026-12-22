<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PosPaymentMethodTest extends TestCase
{
    use RefreshDatabase;

    public function test_cashier_pos_routes_are_disabled_on_the_admin_website(): void
    {
        $this->seed();
        $user = User::where('email', 'tenant@blesspos.test')->firstOrFail();

        $this->actingAs($user)
            ->get(route('pos.index'))
            ->assertNotFound();

        $this->post(route('pos.store'), [])
            ->assertNotFound();
    }
}
