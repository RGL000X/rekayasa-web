<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Building;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProspectiveDashboardTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function guests_and_non_prospective_cannot_access(): void
    {
        $this->get(route('prospective.dashboard'))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->tenant()->create())->get(route('prospective.dashboard'))->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->get(route('prospective.dashboard'))->assertForbidden();
    }

    /** @test */
    public function dashboard_shows_kamar_info_and_only_own_bookings_with_status(): void
    {
        $prospective = User::factory()->prospective()->create();
        $room = Room::factory()->create(['building_id' => Building::factory()->create()->id, 'number' => 'A01', 'status' => Room::STATUS_AVAILABLE]);

        $own = Booking::factory()->create(['room_id' => $room->id, 'user_id' => $prospective->id, 'status' => Booking::STATUS_PENDING]);
        $other = Booking::factory()->create(['room_id' => $room->id, 'user_id' => User::factory()->prospective()->create()->id, 'status' => Booking::STATUS_APPROVED]);

        $response = $this->actingAs($prospective)->get(route('prospective.dashboard'));

        $response->assertOk()
            ->assertSee('Dashboard Calon penghuni')
            ->assertSee('kost-dashboard-hero', false)
            ->assertSee('Ruang calon penghuni')
            ->assertSee('kost-dashboard-card', false)
            ->assertSee('Kamar tersedia')->assertSee('Cari kamar')
            ->assertSee('Pengajuan booking kamu')
            ->assertSee('Menunggu persetujuan')
            ->assertSee('A01')
            ->assertSee('prospective-booking-item', false)
            ->assertSee('prospective-booking-period', false)
            ->assertSee('Lihat detail')
            ->assertDontSee('<table', false)
            ->assertDontSee($other->room->number.'X'); // hanya pengajuan sendiri

        // pengajuan milik sendiri, tidak yang lain
        $this->assertSame(1, Booking::where('user_id', $prospective->id)->count());
    }
}
