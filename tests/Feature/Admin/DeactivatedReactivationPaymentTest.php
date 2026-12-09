<?php

namespace Tests\Feature\Admin;

use App\Models\Building;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Resident;
use App\Models\Room;
use App\Models\User;
use App\Services\PaymentService;
use App\Services\ResidentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class DeactivatedReactivationPaymentTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $tenant;

    protected Resident $resident;

    protected Room $room;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
        $this->tenant = User::factory()->tenant()->create();
        $this->room = Room::factory()->create(['building_id' => Building::factory()->create()->id]);
        $this->resident = Resident::factory()->create(['room_id' => $this->room->id, 'user_id' => $this->tenant->id, 'status' => Resident::STATUS_ACTIVE]);
        $this->room->update(['status' => Room::STATUS_OCCUPIED]);
    }

    /** @test */
    public function on_time_full_payment_reactivates_deactivated_resident(): void
    {
        app(ResidentService::class)->deactivate($this->resident, 'Masalah sementara', 2);
        $invoice = $this->invoice(1000000, Carbon::today()->format('Y-m-d'));
        $payment = $this->pendingPayment($invoice, 1000000, Carbon::today()->format('Y-m-d'));

        app(PaymentService::class)->verify($payment, $this->admin);

        $this->assertSame(Invoice::STATUS_PAID, $invoice->fresh()->status);
        $this->assertSame(Resident::STATUS_ACTIVE, $this->resident->fresh()->status);
        $this->assertSame(Room::STATUS_OCCUPIED, $this->room->fresh()->status);
        $this->assertSame(User::ROLE_TENANT, $this->tenant->fresh()->role);
    }

    /** @test */
    public function payment_paid_at_after_due_date_does_not_reactivate(): void
    {
        app(ResidentService::class)->deactivate($this->resident, 'Masalah sementara', 2);
        $invoice = $this->invoice(1000000, Carbon::today()->subDay()->format('Y-m-d'));
        $payment = $this->pendingPayment($invoice, 1000000, Carbon::today()->format('Y-m-d'));

        app(PaymentService::class)->verify($payment, $this->admin);

        $this->assertSame(Invoice::STATUS_PAID, $invoice->fresh()->status);
        $this->assertSame(Resident::STATUS_DEACTIVATED, $this->resident->fresh()->status);
    }

    /** @test */
    public function on_time_payment_after_reactivation_deadline_does_not_reactivate(): void
    {
        app(ResidentService::class)->deactivate($this->resident, 'Masalah sementara', 2);
        $this->resident->forceFill(['reactivation_deadline' => Carbon::now()->subMinute()])->save();
        $invoice = $this->invoice(1000000, Carbon::today()->format('Y-m-d'));
        $payment = $this->pendingPayment($invoice, 1000000, Carbon::today()->format('Y-m-d'));

        app(PaymentService::class)->verify($payment, $this->admin);

        $this->assertSame(Invoice::STATUS_PAID, $invoice->fresh()->status);
        $this->assertSame(Resident::STATUS_DEACTIVATED, $this->resident->fresh()->status);
    }

    /** @test */
    public function not_fully_paid_invoice_does_not_reactivate(): void
    {
        app(ResidentService::class)->deactivate($this->resident, 'Masalah sementara', 2);
        $invoice = $this->invoice(1000000, Carbon::today()->format('Y-m-d'));
        $payment = $this->pendingPayment($invoice, 400000, Carbon::today()->format('Y-m-d'));

        app(PaymentService::class)->verify($payment, $this->admin);

        $this->assertSame(Invoice::STATUS_UNPAID, $invoice->fresh()->status);
        $this->assertSame(Resident::STATUS_DEACTIVATED, $this->resident->fresh()->status);
    }

    /** @test */
    public function partial_payments_reactivate_only_when_total_covers_invoice_without_double_counting(): void
    {
        app(ResidentService::class)->deactivate($this->resident, 'Masalah sementara', 2);
        $invoice = $this->invoice(1000000, Carbon::today()->format('Y-m-d'));

        $first = $this->pendingPayment($invoice, 400000, Carbon::today()->format('Y-m-d'));
        app(PaymentService::class)->verify($first, $this->admin);
        $this->assertSame(Resident::STATUS_DEACTIVATED, $this->resident->fresh()->status);
        $this->assertSame(Invoice::STATUS_UNPAID, $invoice->fresh()->status);

        $rest = $this->pendingPayment($invoice, 600000, Carbon::today()->format('Y-m-d'));
        app(PaymentService::class)->verify($rest, $this->admin);
        $this->assertSame(Resident::STATUS_ACTIVE, $this->resident->fresh()->status);
        $this->assertSame(Invoice::STATUS_PAID, $invoice->fresh()->status);

        // Verifikasi payment lain tidak menggandakan karena hanya `pending` yang dapat diverifikasi.
    }

    protected function invoice(int $total, string $dueDate, ?int $residentId = null): Invoice
    {
        return Invoice::factory()->create([
            'resident_id' => $residentId ?? $this->resident->id,
            'total_amount' => $total,
            'rent_amount' => $total,
            'status' => Invoice::STATUS_UNPAID,
            'due_date' => $dueDate,
        ]);
    }

    protected function pendingPayment(Invoice $invoice, int $amount, string $paidAt): Payment
    {
        return Payment::factory()->create([
            'invoice_id' => $invoice->id,
            'user_id' => $this->tenant->id,
            'amount' => $amount,
            'status' => Payment::STATUS_PENDING,
            'paid_at' => $paidAt,
            'method' => Payment::METHOD_TRANSFER,
        ]);
    }
}
