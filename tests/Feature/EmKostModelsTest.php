<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Complaint;
use App\Models\Facility;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Resident;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmKostModelsTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function room_belongs_to_building_and_syncs_facilities(): void
    {
        $room = Room::factory()->create();
        $facility = Facility::factory()->create();

        $room->facilities()->attach($facility);

        $this->assertTrue($room->building->rooms->contains($room));
        $this->assertTrue($room->facilities->contains($facility));
        $this->assertTrue($facility->rooms->contains($room));
    }

    /** @test */
    public function booking_belongs_to_user_and_room(): void
    {
        $booking = Booking::factory()->create();

        $this->assertSame(Booking::STATUS_PENDING, $booking->status);
        $this->assertTrue($booking->user->bookings->contains($booking));
        $this->assertTrue($booking->room->bookings->contains($booking));
    }

    /** @test */
    public function resident_has_invoices_and_room_tracks_active_resident(): void
    {
        $resident = Resident::factory()->create(['status' => Resident::STATUS_ACTIVE]);
        $invoice = Invoice::factory()->create(['resident_id' => $resident->id]);

        $this->assertTrue($resident->invoices->contains($invoice));
        $this->assertTrue($resident->room->activeResident->is($resident));
        $this->assertSame($invoice->resident->room->id, $resident->room->id);
    }

    /** @test */
    public function invoice_has_payments_and_payment_belongs_to_invoice_and_user(): void
    {
        $invoice = Invoice::factory()->create();
        $payment = Payment::factory()->create(['invoice_id' => $invoice->id]);

        $this->assertTrue($invoice->payments->contains($payment));
        $this->assertTrue($payment->invoice->is($invoice));
        $this->assertNotNull($payment->user);
        $this->assertSame(Payment::STATUS_PENDING, $payment->status);
    }

    /** @test */
    public function complaint_has_events_and_belongs_to_user_and_room(): void
    {
        $complaint = Complaint::factory()->create();
        $complaint->events()->create(['note' => 'Diproses oleh admin', 'status' => Complaint::STATUS_PROCESSING]);

        $this->assertSame(Complaint::STATUS_SUBMITTED, $complaint->fresh()->status);
        $this->assertCount(1, $complaint->events);
        $this->assertNotNull($complaint->user);
        $this->assertNotNull($complaint->room);
    }

    /** @test */
    public function user_roles_and_sensitive_fields(): void
    {
        $admin = User::factory()->admin()->create();
        $tenant = User::factory()->tenant()->create(['id_card_path' => 'ktp/secret.jpg']);
        $prospective = User::factory()->create();

        $this->assertTrue($admin->isAdmin());
        $this->assertTrue($tenant->isTenant());
        $this->assertTrue($prospective->isProspective());
        $this->assertArrayNotHasKey('id_card_path', $tenant->toArray());
        $this->assertArrayNotHasKey('password', $tenant->toArray());
    }
}
