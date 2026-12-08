<?php

namespace Tests\Feature\Admin;

use App\Models\Booking;
use App\Models\Building;
use App\Models\Facility;
use App\Models\Resident;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoomManagementTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected Building $building;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create();
        $this->building = Building::factory()->create();
    }

    /** @test */
    public function guests_and_non_admins_cannot_manage_rooms(): void
    {
        $this->get(route('admin.kamar.index'))->assertRedirect(route('login'));

        $tenant = User::factory()->tenant()->create();
        $this->actingAs($tenant)->get(route('admin.kamar.index'))->assertForbidden();
        $this->actingAs($tenant)->post(route('admin.kamar.store'), [])->assertForbidden();
        $this->actingAs(User::factory()->prospective()->create())->get(route('admin.kamar.create'))->assertForbidden();
    }

    /** @test */
    public function admin_can_view_kamar_index(): void
    {
        $this->actingAs($this->admin)->get(route('admin.kamar.index'))->assertOk()->assertSee('Kelola Kamar');
    }

    /** @test */
    public function admin_can_render_create_room_form(): void
    {
        $this->actingAs($this->admin)->get(route('admin.kamar.create'))
            ->assertOk()
            ->assertSee('Tambah Kamar')
            ->assertSee('Tanggal tersedia');
    }

    /** @test */
    public function admin_can_create_room_with_validation_and_sync_facilities(): void
    {
        $facility = Facility::factory()->create();

        $response = $this->actingAs($this->admin)->post(route('admin.kamar.store'), [
            'building_id' => $this->building->id,
            'number' => 'A01',
            'floor' => 1,
            'size' => '3x4',
            'monthly_rent' => 1200000,
            'status' => Room::STATUS_AVAILABLE,
            'available_at' => '2026-12-15',
            'description' => 'Kamar nyaman',
            'photo' => null,
            'terms' => null,
            'facilities' => [$facility->id],
            // field asing tidak disimpan (mass assignment):
            'role' => 'admin', 'is_admin' => 1, 'id' => 999,
        ]);

        $response->assertRedirect(route('admin.kamar.index'));

        $room = Room::where('number', 'A01')->firstOrFail();
        $this->assertSame($this->building->id, $room->building_id);
        $this->assertSame('1200000.00', $room->monthly_rent);
        $this->assertTrue($room->facilities->contains($facility));
        $this->assertNotSame(999, $room->id);
    }

    /** @test */
    public function room_creation_validates_required_fields_and_values(): void
    {
        $this->actingAs($this->admin);

        // kosong
        $this->post(route('admin.kamar.store'), [])
            ->assertSessionHasErrors(['building_id', 'number', 'floor', 'size', 'monthly_rent', 'status']);

        $base = ['building_id' => $this->building->id, 'number' => 'X', 'floor' => 1, 'size' => '3x4',
            'monthly_rent' => 1000000, 'status' => 'available'];

        // building tidak ada
        $this->post(route('admin.kamar.store'), array_merge($base, ['building_id' => 9999]))->assertSessionHasErrors('building_id');
        // monthly_rent bukan angka / negatif
        $this->post(route('admin.kamar.store'), array_merge($base, ['monthly_rent' => 'abc']))->assertSessionHasErrors('monthly_rent');
        $this->post(route('admin.kamar.store'), array_merge($base, ['monthly_rent' => -5]))->assertSessionHasErrors('monthly_rent');
        // status tidak valid
        $this->post(route('admin.kamar.store'), array_merge($base, ['status' => 'hacked']))->assertSessionHasErrors('status');
        // facilities.* tidak ada
        $this->post(route('admin.kamar.store'), array_merge($base, ['facilities' => [9999]]))->assertSessionHasErrors('facilities.0');
    }

    /** @test */
    public function room_number_must_be_unique_per_building(): void
    {
        Room::factory()->create(['building_id' => $this->building->id, 'number' => 'A01']);

        $payload = ['building_id' => $this->building->id, 'number' => 'A01', 'floor' => 1, 'size' => '3x4',
            'monthly_rent' => 1000000, 'status' => 'available'];

        $this->actingAs($this->admin)->post(route('admin.kamar.store'), $payload)->assertSessionHasErrors('number');

        // nomor sama di gedung LAIN boleh
        $other = Building::factory()->create();
        $this->actingAs($this->admin)->post(route('admin.kamar.store'), array_merge($payload, ['building_id' => $other->id]))
            ->assertSessionHasNoErrors();
    }

    /** @test */
    public function admin_can_update_room_and_keep_unique_number(): void
    {
        $room = Room::factory()->create(['building_id' => $this->building->id, 'number' => 'A01', 'monthly_rent' => 1000000]);

        $response = $this->actingAs($this->admin)->put(route('admin.kamar.update', $room), [
            'building_id' => $this->building->id, 'number' => 'A01', 'floor' => 2, 'size' => '4x4',
            'monthly_rent' => 1500000, 'status' => Room::STATUS_MAINTENANCE,
        ]);

        $response->assertRedirect(route('admin.kamar.index'));
        $room->refresh();
        $this->assertSame(2, $room->floor);
        $this->assertSame('1500000.00', $room->monthly_rent);
        $this->assertSame(Room::STATUS_MAINTENANCE, $room->status);
    }

    /** @test */
    public function admin_can_delete_available_empty_room(): void
    {
        $room = Room::factory()->create(['building_id' => $this->building->id, 'status' => Room::STATUS_AVAILABLE]);

        $this->actingAs($this->admin)->delete(route('admin.kamar.destroy', $room))->assertRedirect(route('admin.kamar.index'));
        $this->assertDatabaseMissing('rooms', ['id' => $room->id]);
    }

    /** @test */
    public function cannot_delete_room_that_is_occupied_or_booked(): void
    {
        $occupied = Room::factory()->create(['building_id' => $this->building->id, 'status' => Room::STATUS_OCCUPIED]);
        $booked = Room::factory()->create(['building_id' => $this->building->id, 'status' => Room::STATUS_BOOKED]);

        $this->actingAs($this->admin)->delete(route('admin.kamar.destroy', $occupied))->assertForbidden();
        $this->actingAs($this->admin)->delete(route('admin.kamar.destroy', $booked))->assertForbidden();

        $this->assertDatabaseHas('rooms', ['id' => $occupied->id]);
        $this->assertDatabaseHas('rooms', ['id' => $booked->id]);
    }

    /** @test */
    public function cannot_delete_room_with_active_resident(): void
    {
        $room = Room::factory()->create(['building_id' => $this->building->id, 'status' => Room::STATUS_AVAILABLE]);
        Resident::factory()->create(['room_id' => $room->id, 'status' => Resident::STATUS_ACTIVE]);

        $this->actingAs($this->admin)->delete(route('admin.kamar.destroy', $room))->assertForbidden();
        $this->assertDatabaseHas('rooms', ['id' => $room->id]);
    }

    /** @test */
    public function cannot_delete_room_with_pending_or_approved_booking(): void
    {
        foreach ([Booking::STATUS_PENDING, Booking::STATUS_APPROVED] as $status) {
            $room = Room::factory()->create(['building_id' => $this->building->id, 'status' => Room::STATUS_AVAILABLE]);
            Booking::factory()->create(['room_id' => $room->id, 'status' => $status]);

            $this->actingAs($this->admin)->delete(route('admin.kamar.destroy', $room))->assertForbidden();
            $this->assertDatabaseHas('rooms', ['id' => $room->id]);
        }
    }

    /** @test */
    public function non_admin_cannot_delete_room(): void
    {
        $room = Room::factory()->create(['building_id' => $this->building->id, 'status' => Room::STATUS_AVAILABLE]);

        $this->actingAs(User::factory()->tenant()->create())->delete(route('admin.kamar.destroy', $room))->assertForbidden();
        $this->assertDatabaseHas('rooms', ['id' => $room->id]);
    }
}
