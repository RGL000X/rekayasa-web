<?php

namespace Tests\Feature\Admin;

use App\Models\Booking;
use App\Models\BookingEvent;
use App\Models\Building;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class BookingReviewTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected Room $room;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create();
        $this->room = Room::factory()->create(['building_id' => Building::factory()->create()->id, 'status' => Room::STATUS_AVAILABLE]);
    }

    /** @test */
    public function guests_and_non_admins_cannot_review(): void
    {
        $booking = Booking::factory()->create(['room_id' => $this->room->id]);

        $this->post(route('admin.bookings.approve', $booking))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->tenant()->create())->post(route('admin.bookings.approve', $booking))->assertForbidden();
        $this->actingAs(User::factory()->prospective()->create())->post(route('admin.bookings.reject', $booking))->assertForbidden();
        $this->actingAs(User::factory()->tenant()->create())->get(route('admin.bookings.index'))->assertForbidden();
    }

    /** @test */
    public function admin_can_view_pending_queue(): void
    {
        Booking::factory()->create(['room_id' => $this->room->id, 'status' => Booking::STATUS_PENDING]);
        $this->actingAs($this->admin)->get(route('admin.bookings.index'))->assertOk()->assertSee('Kelola Pemesanan');
    }

    /** @test */
    public function admin_can_approve_pending_booking_sets_room_occupied_creates_resident_and_records_event(): void
    {
        $start = Carbon::parse('2026-12-10');
        $booking = Booking::factory()->create(['room_id' => $this->room->id, 'status' => Booking::STATUS_PENDING,
            'start_date' => $start->format('Y-m-d'), 'end_date' => $start->copy()->addMonthNoOverflow()->format('Y-m-d')]);
        $booking->user->forceFill(['id_card_verified_at' => now()])->save();

        $response = $this->actingAs($this->admin)->post(route('admin.bookings.approve', $booking), ['admin_notes' => 'OK']);

        $response->assertRedirect(route('admin.bookings.index'));

        $booking->refresh();
        $this->assertSame(Booking::STATUS_APPROVED, $booking->status);
        $this->assertSame($this->admin->id, $booking->reviewed_by);
        $this->assertNotNull($booking->reviewed_at);
        $this->assertSame('OK', $booking->admin_notes);
        // E.3: kamar terisi + penghuni ditautkan + peran penghuni
        $this->assertSame(Room::STATUS_OCCUPIED, $this->room->fresh()->status);
        $this->assertDatabaseHas('residents', ['user_id' => $booking->user_id, 'room_id' => $this->room->id, 'status' => 'active']);
        $this->assertSame(User::ROLE_TENANT, User::find($booking->user_id)->role);

        $this->assertDatabaseHas('booking_events', ['booking_id' => $booking->id, 'from_status' => 'pending', 'to_status' => 'approved', 'user_id' => $this->admin->id]);
    }

    /** @test */
    public function approving_booking_does_not_make_unverified_calon_penghuni_a_tenant(): void
    {
        $booking = Booking::factory()->create(['room_id' => $this->room->id, 'status' => Booking::STATUS_PENDING]);

        $this->actingAs($this->admin)->post(route('admin.bookings.approve', $booking))->assertRedirect();

        $booking->refresh();

        $this->assertSame(Booking::STATUS_APPROVED, $booking->status);       // booking kamar boleh disetujui
        $this->assertSame(User::ROLE_PROSPECTIVE, $booking->user->fresh()->role); // peran tetap calon penghuni
        $this->assertNull($booking->user->fresh()->id_card_verified_at);
    }

    /** @test */
    public function admin_can_reject_pending_booking_without_changing_room_and_records_event(): void
    {
        $booking = Booking::factory()->create(['room_id' => $this->room->id, 'status' => Booking::STATUS_PENDING]);

        $this->actingAs($this->admin)->post(route('admin.bookings.reject', $booking), ['admin_notes' => 'Tidak memenuhi syarat'])
            ->assertRedirect(route('admin.bookings.index'));

        $booking->refresh();
        $this->assertSame(Booking::STATUS_REJECTED, $booking->status);
        $this->assertSame($this->admin->id, $booking->reviewed_by);
        $this->assertNotNull($booking->reviewed_at);
        $this->assertSame('Tidak memenuhi syarat', $booking->admin_notes);
        // Kamar tetap available.
        $this->assertSame(Room::STATUS_AVAILABLE, $this->room->fresh()->status);
        $this->assertDatabaseHas('booking_events', ['booking_id' => $booking->id, 'to_status' => 'rejected']);
    }

    /** @test */
    public function cannot_double_approve_or_approve_non_pending(): void
    {
        $booking = Booking::factory()->create(['room_id' => $this->room->id, 'status' => Booking::STATUS_PENDING]);

        $this->actingAs($this->admin)->post(route('admin.bookings.approve', $booking))->assertRedirect(route('admin.bookings.index'));

        // kedua kali -> 422
        $this->actingAs($this->admin)->post(route('admin.bookings.approve', $booking))->assertStatus(422);
        // reject setelah approved -> 422
        $this->actingAs($this->admin)->post(route('admin.bookings.reject', $booking))->assertStatus(422);

        // hanya satu event approved
        $this->assertSame(1, BookingEvent::where('booking_id', $booking->id)->where('to_status', 'approved')->count());
    }

    /** @test */
    public function approval_rechecks_conflict_and_fails_if_room_taken(): void
    {
        $start = Carbon::parse('2026-12-10');
        $end = $start->copy()->addMonthNoOverflow();

        // kamar sudah punya booking approved yang tumpang tindih
        Booking::factory()->create(['room_id' => $this->room->id, 'status' => Booking::STATUS_APPROVED,
            'start_date' => $start->format('Y-m-d'), 'end_date' => $end->format('Y-m-d')]);

        // pending lain pada periode sama
        $pending = Booking::factory()->create(['room_id' => $this->room->id, 'status' => Booking::STATUS_PENDING,
            'start_date' => $start->format('Y-m-d'), 'end_date' => $end->format('Y-m-d')]);

        // menyetujui pending kedua harus gagal karena bentrok (kamar sudah terisi); tidak disetujui; error disampaikan
        $this->actingAs($this->admin)->post(route('admin.bookings.approve', $pending))
            ->assertSessionHasErrors();

        $this->assertSame(Booking::STATUS_PENDING, $pending->fresh()->status);
    }

    /** @test */
    public function approving_one_pending_auto_rejects_conflicting_pending(): void
    {
        $start = Carbon::parse('2026-12-10');
        $end = $start->copy()->addMonthNoOverflow();

        $a = Booking::factory()->create(['room_id' => $this->room->id, 'status' => Booking::STATUS_PENDING,
            'start_date' => $start->format('Y-m-d'), 'end_date' => $end->format('Y-m-d')]);
        $b = Booking::factory()->create(['room_id' => $this->room->id, 'status' => Booking::STATUS_PENDING,
            'start_date' => $start->copy()->addDays(3)->format('Y-m-d'), 'end_date' => $end->copy()->addDays(3)->format('Y-m-d')]);
        // pending yang TIDAK bentrok tetap pending
        $c = Booking::factory()->create(['room_id' => $this->room->id, 'status' => Booking::STATUS_PENDING,
            'start_date' => $end->copy()->addDays(5)->format('Y-m-d'), 'end_date' => $end->copy()->addMonthNoOverflow()->format('Y-m-d')]);

        $this->actingAs($this->admin)->post(route('admin.bookings.approve', $a))->assertRedirect(route('admin.bookings.index'));

        $this->assertSame(Booking::STATUS_APPROVED, $a->fresh()->status);
        $this->assertSame(Booking::STATUS_REJECTED, $b->fresh()->status);   // auto-reject bentrok
        $this->assertSame(Booking::STATUS_PENDING, $c->fresh()->status);    // tidak bentrok

        $this->assertDatabaseHas('booking_events', ['booking_id' => $b->id, 'to_status' => 'rejected']);
    }

    /** @test */
    public function approval_validates_admin_notes_length(): void
    {
        $booking = Booking::factory()->create(['room_id' => $this->room->id, 'status' => Booking::STATUS_PENDING]);

        $this->actingAs($this->admin)->post(route('admin.bookings.approve', $booking), ['admin_notes' => str_repeat('x', 1001)])
            ->assertSessionHasErrors('admin_notes');
    }

    /** @test */
    public function booking_history_is_shown(): void
    {
        $booking = Booking::factory()->create(['room_id' => $this->room->id, 'status' => Booking::STATUS_PENDING]);
        $this->actingAs($this->admin)->post(route('admin.bookings.approve', $booking));
        $this->actingAs($this->admin)->get(route('admin.bookings.show', $booking))
            ->assertOk()->assertSee('Riwayat perubahan status')->assertSee('Disetujui');
    }
}
