<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Building;
use App\Models\Resident;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class BookingTest extends TestCase
{
    use RefreshDatabase;

    protected Room $room;

    protected User $prospective;

    protected function setUp(): void
    {
        parent::setUp();
        $this->room = Room::factory()->create([
            'building_id' => Building::factory()->create()->id,
            'status' => Room::STATUS_AVAILABLE,
            'monthly_rent' => 1000000,
        ]);
        $this->prospective = User::factory()->prospective()->create();
    }

    /** @test */
    public function guests_cannot_book(): void
    {
        $this->get(route('booking.create', $this->room))->assertRedirect(route('login'));
        $this->post(route('booking.store', $this->room), ['start_date' => now()->addDay()->format('Y-m-d')])
            ->assertRedirect(route('login'));
    }

    /** @test */
    public function booking_form_is_shown_to_authenticated_user(): void
    {
        $this->actingAs($this->prospective)->get(route('booking.create', $this->room))
            ->assertOk()
            ->assertSee('Ajukan Pemesanan')->assertSee('Batal')
            ->assertSee('menunggu persetujuan')->assertSee('Persetujuan pemilik')
            ->assertSee($this->prospective->name)->assertSee($this->prospective->email)
            ->assertSee('Kamar '.$this->room->number)->assertSee('Rp 1.000.000');
    }

    /** @test */
    public function prospective_can_submit_pending_booking_with_one_month_default(): void
    {
        $start = now()->addDay()->format('Y-m-d');

        $response = $this->actingAs($this->prospective)->post(route('booking.store', $this->room), [
            'start_date' => $start,
            // field asing tidak disimpan:
            'status' => 'approved', 'user_id' => 999, 'room_id' => 999, 'admin_notes' => 'x',
        ]);

        $response->assertRedirect(); // ke booking.show
        $this->assertDatabaseCount('bookings', 1);

        $booking = Booking::firstOrFail();
        $this->assertSame(Booking::STATUS_PENDING, $booking->status);
        $this->assertSame($this->prospective->id, $booking->user_id);
        $this->assertSame($this->room->id, $booking->room_id);
        $this->assertSame($start, $booking->start_date->format('Y-m-d'));
        $this->assertSame(Carbon::parse($start)->addMonthNoOverflow()->format('Y-m-d'), $booking->end_date->format('Y-m-d'));
        $this->assertNull($booking->admin_notes);

        // Kamar tidak langsung terisi (E.2 saat persetujuan).
        $this->assertSame(Room::STATUS_AVAILABLE, $this->room->fresh()->status);
    }

    /** @test */
    public function same_applicant_cannot_submit_same_room_for_a_different_period_while_booking_is_pending(): void
    {
        $existing = Booking::factory()->create([
            'user_id' => $this->prospective->id,
            'room_id' => $this->room->id,
            'status' => Booking::STATUS_PENDING,
            'start_date' => now()->addDay()->format('Y-m-d'),
            'end_date' => now()->addMonth()->format('Y-m-d'),
        ]);

        $this->actingAs($this->prospective)
            ->post(route('booking.store', $this->room), [
                'start_date' => now()->addMonths(3)->format('Y-m-d'),
            ])
            ->assertSessionHasErrors([
                'room' => 'Anda sudah memiliki pengajuan pending atau booking disetujui untuk kamar ini. Periode yang berbeda tidak dapat diajukan sebagai booking kedua.',
            ]);

        $this->assertDatabaseCount('bookings', 1);
        $this->assertSame(Booking::STATUS_PENDING, $existing->fresh()->status);
    }

    /** @test */
    public function same_applicant_cannot_resubmit_room_with_approved_booking_for_a_different_period(): void
    {
        Booking::factory()->create([
            'user_id' => $this->prospective->id,
            'room_id' => $this->room->id,
            'status' => Booking::STATUS_APPROVED,
            'start_date' => now()->addDay()->format('Y-m-d'),
            'end_date' => now()->addMonth()->format('Y-m-d'),
        ]);

        $this->actingAs($this->prospective)
            ->post(route('booking.store', $this->room), [
                'start_date' => now()->addMonths(3)->format('Y-m-d'),
            ])
            ->assertSessionHasErrors('room');

        $this->assertDatabaseCount('bookings', 1);
    }

    /** @test */
    public function rejected_or_cancelled_application_does_not_prevent_applicant_from_trying_again(): void
    {
        foreach ([Booking::STATUS_REJECTED, Booking::STATUS_CANCELLED] as $status) {
            Booking::factory()->create([
                'user_id' => $this->prospective->id,
                'room_id' => $this->room->id,
                'status' => $status,
                'start_date' => now()->addDay()->format('Y-m-d'),
                'end_date' => now()->addMonth()->format('Y-m-d'),
            ]);
        }

        $this->actingAs($this->prospective)
            ->post(route('booking.store', $this->room), [
                'start_date' => now()->addMonths(3)->format('Y-m-d'),
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(1, Booking::where('user_id', $this->prospective->id)
            ->where('room_id', $this->room->id)
            ->where('status', Booking::STATUS_PENDING)
            ->count());
    }

    /** @test */
    public function booking_form_explains_existing_same_room_request_instead_of_showing_another_form(): void
    {
        $existing = Booking::factory()->create([
            'user_id' => $this->prospective->id,
            'room_id' => $this->room->id,
            'status' => Booking::STATUS_PENDING,
        ]);

        $this->actingAs($this->prospective)
            ->get(route('booking.create', $this->room))
            ->assertOk()
            ->assertSee('booking-existing-request', false)
            ->assertSee('Anda sudah mengajukan kamar ini')
            ->assertSee('Memilih periode yang berbeda tidak membuat pengajuan kedua.')
            ->assertSee(route('booking.show', $existing), false)
            ->assertDontSee(route('booking.store', $this->room), false);
    }

    /** @test */
    public function booking_validates_dates(): void
    {
        $this->actingAs($this->prospective);

        // start_date wajib + tidak boleh lampau
        $this->post(route('booking.store', $this->room), [])->assertSessionHasErrors('start_date');
        $this->post(route('booking.store', $this->room), ['start_date' => now()->subDay()->format('Y-m-d')])
            ->assertSessionHasErrors('start_date');

        // end_date harus setelah/equal start + masa minimal 1 bulan
        $start = now()->addDay()->format('Y-m-d');
        $this->post(route('booking.store', $this->room), ['start_date' => $start, 'end_date' => now()->format('Y-m-d')])
            ->assertSessionHasErrors('end_date'); // sebelum start
        $this->post(route('booking.store', $this->room), ['start_date' => $start, 'end_date' => $start])
            ->assertSessionHasErrors('end_date'); // minimal 1 bulan
    }

    /** @test */
    public function booking_minimum_one_month(): void
    {
        $start = now()->addDay();
        $tooShort = $start->copy()->addDays(10)->format('Y-m-d');

        $this->actingAs($this->prospective)
            ->post(route('booking.store', $this->room), ['start_date' => $start->format('Y-m-d'), 'end_date' => $tooShort])
            ->assertSessionHasErrors('end_date');

        // 1 bulan penuh OK
        $ok = $start->copy()->addMonthNoOverflow()->format('Y-m-d');
        $this->actingAs($this->prospective)
            ->post(route('booking.store', $this->room), ['start_date' => $start->format('Y-m-d'), 'end_date' => $ok])
            ->assertSessionHasNoErrors();
    }

    /** @test */
    public function booking_rejected_when_room_not_available(): void
    {
        foreach ([Room::STATUS_MAINTENANCE, Room::STATUS_BOOKED, Room::STATUS_OCCUPIED] as $status) {
            $room = Room::factory()->create(['building_id' => $this->room->building_id, 'status' => $status]);
            $this->actingAs($this->prospective)
                ->post(route('booking.store', $room), ['start_date' => now()->addDay()->format('Y-m-d')])
                ->assertSessionHasErrors();
        }
    }

    /** @test */
    public function booking_rejected_when_start_before_available_at(): void
    {
        $room = Room::factory()->create(['building_id' => $this->room->building_id, 'status' => Room::STATUS_AVAILABLE,
            'available_at' => now()->addDays(10)->format('Y-m-d')]);

        $this->actingAs($this->prospective)
            ->post(route('booking.store', $room), ['start_date' => now()->addDay()->format('Y-m-d')])
            ->assertSessionHasErrors('start_date');
    }

    /** @test */
    public function booking_conflict_detection_overlapping_intervals(): void
    {
        $start = now()->addDay()->startOfDay();
        $end = $start->copy()->addMonthNoOverflow();

        // booking pending yang tumpang tindih
        Booking::factory()->create(['room_id' => $this->room->id, 'status' => Booking::STATUS_PENDING,
            'start_date' => $start->copy()->addDays(5)->format('Y-m-d'), 'end_date' => $end->copy()->addDays(5)->format('Y-m-d')]);

        $this->actingAs($this->prospective)
            ->post(route('booking.store', $this->room), ['start_date' => $start->format('Y-m-d'), 'end_date' => $end->format('Y-m-d')])
            ->assertSessionHasErrors('start_date');

        // hanya 1 booking (yang seed)
        $this->assertDatabaseCount('bookings', 1);
    }

    /** @test */
    public function booking_conflict_with_approved_booking(): void
    {
        $start = now()->addDay()->startOfDay();
        $end = $start->copy()->addMonthNoOverflow();

        Booking::factory()->create(['room_id' => $this->room->id, 'status' => Booking::STATUS_APPROVED,
            'start_date' => $start->copy()->subDays(2)->format('Y-m-d'), 'end_date' => $start->copy()->addDays(2)->format('Y-m-d')]);

        $this->actingAs($this->prospective)
            ->post(route('booking.store', $this->room), ['start_date' => $start->format('Y-m-d'), 'end_date' => $end->format('Y-m-d')])
            ->assertSessionHasErrors('start_date');
    }

    /** @test */
    public function booking_conflict_with_active_resident(): void
    {
        $start = now()->addDay()->startOfDay();
        $end = $start->copy()->addMonthNoOverflow();

        Resident::factory()->create(['room_id' => $this->room->id, 'status' => Resident::STATUS_ACTIVE,
            'start_date' => now()->format('Y-m-d'), 'end_date' => null]);

        $this->actingAs($this->prospective)
            ->post(route('booking.store', $this->room), ['start_date' => $start->format('Y-m-d'), 'end_date' => $end->format('Y-m-d')])
            ->assertSessionHasErrors('start_date');
    }

    /** @test */
    public function booking_allows_adjacent_non_overlapping_intervals_and_ignores_cancelled_rejected(): void
    {
        $start = now()->addDay()->startOfDay();
        $end = $start->copy()->addMonthNoOverflow();

        // booking pending yang BERAKHIR tepat saat start (end == start) tidak bentrok [start,end)
        Booking::factory()->create(['room_id' => $this->room->id, 'status' => Booking::STATUS_PENDING,
            'start_date' => $start->copy()->subMonthNoOverflow()->format('Y-m-d'), 'end_date' => $start->format('Y-m-d')]);
        // booking cancelled/rejected tidak dihitung
        Booking::factory()->create(['room_id' => $this->room->id, 'status' => Booking::STATUS_CANCELLED,
            'start_date' => $start->format('Y-m-d'), 'end_date' => $end->format('Y-m-d')]);
        Booking::factory()->create(['room_id' => $this->room->id, 'status' => Booking::STATUS_REJECTED,
            'start_date' => $start->format('Y-m-d'), 'end_date' => $end->format('Y-m-d')]);

        $this->actingAs($this->prospective)
            ->post(route('booking.store', $this->room), ['start_date' => $start->format('Y-m-d'), 'end_date' => $end->format('Y-m-d')])
            ->assertSessionHasNoErrors();

        $this->assertSame(1, Booking::where('status', Booking::STATUS_PENDING)->where('user_id', $this->prospective->id)->count());
    }

    /** @test */
    public function booking_status_page_is_for_owner_or_admin(): void
    {
        $booking = Booking::factory()->create(['room_id' => $this->room->id, 'user_id' => $this->prospective->id]);

        $this->actingAs($this->prospective)->get(route('booking.show', $booking))
            ->assertOk()
            ->assertSee('Menunggu persetujuan')
            ->assertSee('booking-detail-page', false)
            ->assertSee('booking-detail-hero', false)
            ->assertSee('booking-detail-card', false)
            ->assertSee('Informasi pemesanan')
            ->assertSee('Tanggal mulai')
            ->assertSee('Tanggal selesai')
            ->assertSee('booking-confirmation-status-note', false)
            ->assertSee(route('kamar.show', $this->room), false);
        $this->actingAs(User::factory()->tenant()->create())->get(route('booking.show', $booking))->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->get(route('booking.show', $booking))->assertOk();
    }

    /** @test */
    public function booking_confirmation_styles_are_responsive_and_flash_feedback_is_styled(): void
    {
        $css = file_get_contents(resource_path('css/app.css')) ?: '';
        foreach ([
            '.booking-detail-page {',
            '.booking-detail-grid {',
            '.booking-confirmation-status-note.is-pending',
            '.booking-confirmation-actions {',
            '.kost-flash-alert {',
        ] as $style) {
            $this->assertStringContainsString($style, $css, $style);
        }

        $this->actingAs($this->prospective)
            ->withSession(['status' => 'Pengajuan diterima. Menunggu persetujuan pemilik.'])
            ->get(route('booking.show', Booking::factory()->create([
                'room_id' => $this->room->id,
                'user_id' => $this->prospective->id,
            ])))
            ->assertOk()
            ->assertSee('kost-flash-alert', false)
            ->assertSee('Pengajuan diterima. Menunggu persetujuan pemilik.');
    }
}
