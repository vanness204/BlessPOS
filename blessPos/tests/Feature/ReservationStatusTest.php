<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ReservationStatusTest extends TestCase
{
    use RefreshDatabase;

    public function test_reservation_must_progress_through_arrival_and_seating_before_completion(): void
    {
        $this->seed();
        $user = User::where('email', 'tenant@blesspos.test')->firstOrFail();
        $this->actingAs($user)->post(route('reservations.store'), [
            'customer_name' => 'Tamu Status',
            'reservation_at' => now()->addDay()->format('Y-m-d\TH:i'),
            'guest_count' => 2,
        ])->assertRedirect();
        $reservationId = DB::table('reservations')
            ->where('tenant_id', $user->tenant_id)
            ->value('id');

        $this->patch(route('reservations.status', $reservationId), ['status' => 'arrived'])
            ->assertStatus(422);
        $this->patch(route('reservations.status', $reservationId), ['status' => 'confirmed'])
            ->assertRedirect();
        $this->patch(route('reservations.status', $reservationId), ['status' => 'arrived'])
            ->assertRedirect();
        $this->patch(route('reservations.status', $reservationId), ['status' => 'seated'])
            ->assertRedirect();
        $this->patch(route('reservations.status', $reservationId), ['status' => 'completed'])
            ->assertRedirect();
        $this->assertDatabaseHas('reservations', [
            'id' => $reservationId,
            'status' => 'completed',
        ]);
        $this->patch(route('reservations.status', $reservationId), ['status' => 'cancelled'])
            ->assertStatus(422);
    }

    public function test_tenant_cannot_change_another_tenants_reservation(): void
    {
        $this->seed();
        $user = User::where('email', 'tenant@blesspos.test')->firstOrFail();
        $otherTenantId = DB::table('tenants')->insertGetId([
            'foodcourt_id' => $user->foodcourt_id,
            'name' => 'Tenant Reservasi Lain',
            'slug' => 'tenant-reservasi-lain',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $reservationId = DB::table('reservations')->insertGetId([
            'tenant_id' => $otherTenantId,
            'customer_name' => 'Tamu Lain',
            'reservation_at' => now()->addDay(),
            'guest_count' => 2,
            'status' => 'pending',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($user)
            ->patch(route('reservations.status', $reservationId), ['status' => 'confirmed'])
            ->assertNotFound();

        $this->assertDatabaseHas('reservations', [
            'id' => $reservationId,
            'status' => 'pending',
        ]);
    }
}
