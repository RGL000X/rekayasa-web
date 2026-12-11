<?php

namespace Tests\Feature\Admin;

use App\Models\Booking;
use App\Models\BookingEvent;
use App\Models\Building;
use App\Models\Invoice;
use App\Models\Resident;
use App\Models\Room;
use App\Models\User;
use App\Services\ResidentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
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
        $this->actingAs($this->admin)->get(route('admin.bookings.index'))->assertOk()
            ->assertSee('Kelola Pemesanan')
            ->assertSee('kost-dashboard-hero', false)
            ->assertSee('kost-dashboard-card', false)
            ->assertSee('data-dynamic-list-search', false)
            ->assertSee('booking-history-action', false)
            ->assertDontSee('btn-secondary', false);
    }

    /** @test */
    public function empty_booking_list_uses_a_designed_empty_state(): void
    {
        $this->actingAs($this->admin)->get(route('admin.bookings.index'))->assertOk()
            ->assertSee('kost-dashboard-hero', false)
            ->assertSee('kost-dashboard-panel', false)
            ->assertSee('kost-dashboard-empty', false)
            ->assertSee('Belum ada pengajuan pemesanan')
            ->assertSee('Saat calon penghuni mengajukan kamar');
    }

    /** @test */
    public function admin_can_approve_pending_booking_sets_room_occupied_creates_resident_and_records_event(): void
    {
        $start = Carbon::today()->addDays(5);
        $booking = Booking::factory()->create(['room_id' => $this->room->id, 'status' => Booking::STATUS_PENDING,
            'start_date' => $start->format('Y-m-d'), 'end_date' => $start->copy()->addMonthNoOverflow()->format('Y-m-d')]);
        $booking->user->forceFill([
            'role' => User::ROLE_TENANT,
            'id_card_verified_at' => now(),
            'id_card_verification_status' => User::ID_CARD_VERIFICATION_ACCEPTED,
        ])->save();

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

        $invoice = Invoice::query()
            ->whereHas('resident', fn ($query) => $query->where('user_id', $booking->user_id))
            ->whereDate('period_start', $start->format('Y-m-d'))
            ->firstOrFail();
        $notification = DatabaseNotification::query()->where('notifiable_id', $booking->user_id)->firstOrFail();
        $this->assertSame('Bayar tagihan sebelum masuk kamar', data_get($notification->data, 'title'));
        $this->assertSame(route('tenant.payments.create', $invoice), data_get($notification->data, 'link'));
        $this->assertDatabaseHas('invoices', ['id' => $invoice->id, 'status' => Invoice::STATUS_UNPAID]);

        $this->assertDatabaseHas('booking_events', ['booking_id' => $booking->id, 'from_status' => 'pending', 'to_status' => 'approved', 'user_id' => $this->admin->id]);
    }

    /** @test */
    public function approval_requires_ktp_verification_then_activates_the_prospective_user(): void
    {
        $start = Carbon::today()->addDays(3);
        $end = $start->copy()->addMonthNoOverflow();
        $unverifiedTenant = User::factory()->prospective()->create();
        $unverifiedBooking = Booking::factory()->create([
            'room_id' => $this->room->id,
            'user_id' => $unverifiedTenant->id,
            'status' => Booking::STATUS_PENDING,
            'start_date' => $start->format('Y-m-d'),
            'end_date' => $end->format('Y-m-d'),
        ]);

        $this->actingAs($this->admin)
            ->post(route('admin.bookings.approve', $unverifiedBooking))
            ->assertSessionHasErrors('user')
            ->assertSessionHas('booking_approval_blocked.user_name', $unverifiedTenant->name);

        $this->actingAs($this->admin)->get(route('admin.bookings.index'))
            ->assertOk()
            ->assertSee('id="bookingApprovalBlockedModal"', false)
            ->assertSee('Verifikasi KTP calon penghuni terlebih dahulu')
            ->assertSee(route('admin.penghuni.verify', $unverifiedTenant), false);

        $verifiedProspective = User::factory()->prospective()->create(['id_card_verified_at' => now()]);
        $verifiedBooking = Booking::factory()->create([
            'room_id' => $this->room->id,
            'user_id' => $verifiedProspective->id,
            'status' => Booking::STATUS_PENDING,
            'start_date' => $start->format('Y-m-d'),
            'end_date' => $end->format('Y-m-d'),
        ]);

        $this->assertSame(User::ROLE_PROSPECTIVE, $verifiedProspective->fresh()->role);
        $this->assertDatabaseMissing('residents', ['user_id' => $verifiedProspective->id]);

        $this->actingAs($this->admin)
            ->post(route('admin.bookings.approve', $verifiedBooking))
            ->assertRedirect(route('admin.bookings.index'));

        $this->assertSame(Booking::STATUS_REJECTED, $unverifiedBooking->fresh()->status);
        $this->assertSame(Booking::STATUS_APPROVED, $verifiedBooking->fresh()->status);
        $this->assertDatabaseHas('residents', [
            'user_id' => $verifiedProspective->id,
            'room_id' => $this->room->id,
            'status' => Resident::STATUS_ACTIVE,
        ]);
        $this->assertSame(User::ROLE_TENANT, $verifiedProspective->fresh()->role);
        $this->assertSame(Room::STATUS_OCCUPIED, $this->room->fresh()->status);
        $this->assertDatabaseMissing('residents', ['user_id' => $unverifiedTenant->id]);
    }

    /** @test */
    public function prospective_cannot_be_approved_for_a_second_active_room(): void
    {
        $user = User::factory()->prospective()->create([
            'id_card_verified_at' => now(),
            'id_card_verification_status' => User::ID_CARD_VERIFICATION_ACCEPTED,
        ]);
        $otherRoom = Room::factory()->create([
            'building_id' => $this->room->building_id,
            'number' => '105',
            'status' => Room::STATUS_AVAILABLE,
        ]);
        $start = Carbon::today()->addDays(5);
        $end = $start->copy()->addMonthNoOverflow();

        $firstBooking = Booking::factory()->create([
            'user_id' => $user->id,
            'room_id' => $this->room->id,
            'status' => Booking::STATUS_PENDING,
            'start_date' => $start->format('Y-m-d'),
            'end_date' => $end->format('Y-m-d'),
        ]);
        $secondBooking = Booking::factory()->create([
            'user_id' => $user->id,
            'room_id' => $otherRoom->id,
            'status' => Booking::STATUS_PENDING,
            'start_date' => $start->format('Y-m-d'),
            'end_date' => $end->format('Y-m-d'),
        ]);

        $this->actingAs($this->admin)
            ->post(route('admin.bookings.approve', $firstBooking))
            ->assertRedirect(route('admin.bookings.index'));

        $this->actingAs($this->admin)
            ->post(route('admin.bookings.approve', $secondBooking))
            ->assertSessionHasErrors('user')
            ->assertSessionHas('invalid', fn (string $message) => str_contains($message, 'Kamar '.$this->room->number));

        $this->assertSame(Booking::STATUS_APPROVED, $firstBooking->fresh()->status);
        $this->assertSame(Booking::STATUS_PENDING, $secondBooking->fresh()->status);
        $this->assertSame(Room::STATUS_OCCUPIED, $this->room->fresh()->status);
        $this->assertSame(Room::STATUS_AVAILABLE, $otherRoom->fresh()->status);
        $this->assertSame(1, Resident::query()->where('user_id', $user->id)->where('status', Resident::STATUS_ACTIVE)->count());

        $this->get(route('admin.bookings.index'))
            ->assertOk()
            ->assertSee('Tidak dapat disetujui: penghuni masih terikat dengan Kamar '.$this->room->number)
            ->assertDontSee(route('admin.bookings.approve', $secondBooking), false);
    }

    /** @test */
    public function resident_activation_service_also_rejects_unverified_booking_accounts(): void
    {
        $booking = Booking::factory()->create(['room_id' => $this->room->id, 'status' => Booking::STATUS_PENDING]);

        try {
            app(ResidentService::class)->activateFromBooking($booking->load(['user', 'room']));
            $this->fail('An unverified prospective user must not be activated as a resident.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('user', $exception->errors());
        }

        $this->assertDatabaseMissing('residents', ['user_id' => $booking->user_id]);
        $this->assertSame(Room::STATUS_AVAILABLE, $this->room->fresh()->status);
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
        $booking->user->forceFill([
            'role' => User::ROLE_TENANT,
            'id_card_verified_at' => now(),
            'id_card_verification_status' => User::ID_CARD_VERIFICATION_ACCEPTED,
        ])->save();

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
        $pending->user->forceFill([
            'role' => User::ROLE_TENANT,
            'id_card_verified_at' => now(),
            'id_card_verification_status' => User::ID_CARD_VERIFICATION_ACCEPTED,
        ])->save();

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
        $a->user->forceFill([
            'role' => User::ROLE_TENANT,
            'id_card_verified_at' => now(),
            'id_card_verification_status' => User::ID_CARD_VERIFICATION_ACCEPTED,
        ])->save();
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
        $booking->user->forceFill([
            'role' => User::ROLE_TENANT,
            'id_card_verified_at' => now(),
            'id_card_verification_status' => User::ID_CARD_VERIFICATION_ACCEPTED,
        ])->save();
        $this->actingAs($this->admin)->post(route('admin.bookings.approve', $booking));
        $this->actingAs($this->admin)->get(route('admin.bookings.show', $booking))
            ->assertOk()
            ->assertSee('booking-detail-page', false)
            ->assertSee('booking-detail-hero', false)
            ->assertSee('Ringkasan pemesanan')
            ->assertSee('Calon penghuni')
            ->assertSee('Riwayat perubahan status')
            ->assertSee('booking-timeline', false)
            ->assertSee('Disetujui')
            ->assertSee('Direview oleh');
    }

    /** @test */
    public function booking_detail_has_a_clear_empty_state_when_no_status_history_exists(): void
    {
        $booking = Booking::factory()->create(['room_id' => $this->room->id, 'status' => Booking::STATUS_PENDING]);

        $this->actingAs($this->admin)->get(route('admin.bookings.show', $booking))
            ->assertOk()
            ->assertSee('Belum ada riwayat perubahan')
            ->assertSee('Aktivitas status booking akan tercatat di sini.');
    }
}
