<?php

namespace Tests\Feature\Admin;

use App\Models\Building;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Resident;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentVerificationTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $tenant;

    protected Invoice $invoice;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
        $this->tenant = User::factory()->tenant()->create();
        $room = Room::factory()->create(['building_id' => Building::factory()->create()->id, 'monthly_rent' => 1000000]);
        $resident = Resident::factory()->create(['room_id' => $room->id, 'user_id' => $this->tenant->id]);
        $this->invoice = Invoice::factory()->create(['resident_id' => $resident->id, 'total_amount' => 1000000, 'rent_amount' => 1000000, 'status' => Invoice::STATUS_UNPAID]);
    }

    protected function pendingPayment(array $attrs = []): Payment
    {
        return Payment::factory()->create(array_merge([
            'invoice_id' => $this->invoice->id, 'user_id' => $this->tenant->id,
            'amount' => 1000000, 'method' => 'transfer', 'status' => Payment::STATUS_PENDING,
        ], $attrs));
    }

    /** @test */
    public function guests_and_non_admins_cannot_verify(): void
    {
        $payment = $this->pendingPayment();

        $this->post(route('admin.pembayaran.verify', $payment))->assertRedirect(route('login'));
        $this->actingAs($this->tenant)->post(route('admin.pembayaran.verify', $payment))->assertForbidden();
        $this->actingAs(User::factory()->prospective()->create())->post(route('admin.pembayaran.reject', $payment), ['rejection_reason' => 'x'])->assertForbidden();
        $this->actingAs($this->tenant)->get(route('admin.pembayaran.index'))->assertForbidden();
    }

    /** @test */
    public function admin_can_view_payments(): void
    {
        $this->pendingPayment();
        $this->actingAs($this->admin)->get(route('admin.pembayaran.index'))->assertOk()->assertSee('Verifikasi Pembayaran');
    }

    /** @test */
    public function admin_accepts_payment_marks_invoice_paid_and_records_verification(): void
    {
        $payment = $this->pendingPayment();

        $this->actingAs($this->admin)->post(route('admin.pembayaran.verify', $payment))
            ->assertRedirect(route('admin.pembayaran.index'));

        $payment->refresh();
        $this->assertSame(Payment::STATUS_ACCEPTED, $payment->status);
        $this->assertSame($this->admin->id, $payment->verified_by);
        $this->assertNotNull($payment->verified_at);
        $this->assertNull($payment->rejection_reason);

        // invoice lunas; riwayat tetap
        $this->assertSame(Invoice::STATUS_PAID, $this->invoice->fresh()->status);
        $this->assertDatabaseHas('payments', ['id' => $payment->id]);
    }

    /** @test */
    public function admin_rejects_payment_requires_reason_keeps_invoice_unpaid_and_records(): void
    {
        $payment = $this->pendingPayment();

        // alasan wajib
        $this->actingAs($this->admin)->post(route('admin.pembayaran.reject', $payment), ['rejection_reason' => ''])
            ->assertSessionHasErrors('rejection_reason');

        $this->actingAs($this->admin)->post(route('admin.pembayaran.reject', $payment), ['rejection_reason' => 'Bukti tidak sesuai nominal'])
            ->assertRedirect(route('admin.pembayaran.index'))
            ->assertSessionHas('status_type', 'warning')
            ->assertSessionHas('status', 'Pembayaran ditolak.');

        $payment->refresh();
        $this->assertSame(Payment::STATUS_REJECTED, $payment->status);
        $this->assertSame('Bukti tidak sesuai nominal', $payment->rejection_reason);
        $this->assertSame($this->admin->id, $payment->verified_by);
        $this->assertNotNull($payment->verified_at);
        // invoice belum lunas; riwayat tidak dihapus
        $this->assertSame(Invoice::STATUS_UNPAID, $this->invoice->fresh()->status);
        $this->assertDatabaseHas('payments', ['id' => $payment->id]);
    }

    /** @test */
    public function cannot_verify_or_reject_non_pending_payment(): void
    {
        $accepted = $this->pendingPayment(['status' => Payment::STATUS_ACCEPTED]);

        $this->actingAs($this->admin)->post(route('admin.pembayaran.verify', $accepted))->assertStatus(422);
        $this->actingAs($this->admin)->post(route('admin.pembayaran.reject', $accepted), ['rejection_reason' => 'x'])->assertStatus(422);

        $rejected = $this->pendingPayment(['status' => Payment::STATUS_REJECTED]);
        $this->actingAs($this->admin)->post(route('admin.pembayaran.verify', $rejected))->assertStatus(422);
    }

    /** @test */
    public function invoice_paid_requires_accepted_total_covering_invoice(): void
    {
        // nominal tidak menutup total → invoice tidak lunas meski accepted
        $partial = $this->pendingPayment(['amount' => 400000]);
        $this->actingAs($this->admin)->post(route('admin.pembayaran.verify', $partial));
        $this->assertSame(Invoice::STATUS_UNPAID, $this->invoice->fresh()->status); // accepted 400k < 1.000k

        // tambah pembayaran pending sisanya, verifikasi → total accepted menutupi → paid
        $rest = $this->pendingPayment(['amount' => 600000]);
        $this->actingAs($this->admin)->post(route('admin.pembayaran.verify', $rest));
        $this->assertSame(Invoice::STATUS_PAID, $this->invoice->fresh()->status);
    }

    /** @test */
    public function nominal_recorded_and_consistent(): void
    {
        $payment = $this->pendingPayment(['amount' => 1000000]);
        $this->actingAs($this->admin)->post(route('admin.pembayaran.verify', $payment));
        $this->assertSame('1000000.00', $payment->fresh()->amount);
        $this->assertSame(Invoice::STATUS_PAID, $this->invoice->fresh()->status);
    }
}
