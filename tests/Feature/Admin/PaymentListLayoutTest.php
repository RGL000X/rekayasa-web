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

class PaymentListLayoutTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected Room $room;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create(['name' => 'Admin Demo']);
        $this->room = Room::factory()->create([
            'building_id' => Building::factory()->create()->id,
            'number' => 'A1',
        ]);
    }

    /** @test */
    public function admin_payment_page_renders_compact_cards_filters_and_stats(): void
    {
        $pending = $this->payment(Payment::STATUS_PENDING, 1_000_000, [
            'sender_name' => 'Budi Santoso',
            'method' => Payment::METHOD_TRANSFER,
            'proof_path' => 'payment-proofs/bukti.jpg',
            'paid_at' => '2026-12-01 10:00:00',
        ]);
        $this->payment(Payment::STATUS_ACCEPTED, 500_000, [
            'verified_by' => $this->admin->id,
            'verified_at' => '2026-12-09 19:16:00',
        ]);
        $this->payment(Payment::STATUS_REJECTED, 250_000, [
            'rejection_reason' => 'Nominal tidak sesuai',
        ]);

        // Penghuni + kamar pada pembayaran pertama untuk memeriksa ringkasan kartu.
        $pending->invoice->resident->user->update(['name' => 'Andi Wijaya']);
        $pending->invoice->resident->room->update(['number' => 'A1']);
        $pending->invoice->update([
            'period_start' => '2026-12-01',
            'period_end' => '2026-12-31',
            'total_amount' => 1_000_000,
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.pembayaran.index'))->assertOk();
        $html = $response->getContent();

        // Struktur ringkas + responsif, bukan tabel lebar.
        $this->assertStringContainsString('payment-page-hero', $html);
        $this->assertStringContainsString('payment-kpis', $html);
        $this->assertStringContainsString('payment-card', $html);
        $this->assertStringContainsString('col-xxl-6 payment-item', $html);
        $this->assertStringContainsString('payment-card-summary', $html);
        $this->assertStringContainsString('payment-more-details', $html);
        $this->assertStringContainsString('payment-meta-grid', $html);
        $this->assertStringContainsString('payment-card-actions', $html);
        $this->assertStringContainsString('payment-reject-disclosure', $html);
        $this->assertStringContainsString('Tolak pembayaran', $html);
        $this->assertStringContainsString('<textarea name="rejection_reason"', $html);
        $this->assertStringContainsString('payment-reject-form', $html);
        $this->assertStringNotContainsString('<table', $html);

        // Filter + pencarian + urutan dinamis.
        $this->assertStringContainsString('data-payments-page', $html);
        $this->assertStringContainsString('data-payment-search', $html);
        $this->assertStringContainsString('Cari pembayaran', $html);
        $this->assertStringContainsString('dynamic-toolbar-grid dynamic-toolbar-primary-grid payment-toolbar-grid', $html);
        $this->assertStringContainsString('<details class="dynamic-toolbar-advanced">', $html);
        $this->assertStringContainsString('dynamic-toolbar-field dynamic-toolbar-search', $html);
        $this->assertStringContainsString('dynamic-toolbar-footer payment-toolbar-footer', $html);
        $this->assertStringContainsString('dynamic-toolbar-reset', $html);
        $this->assertStringContainsString('data-payment-status-filters', $html);
        $this->assertStringContainsString('data-payment-status=""', $html);
        $this->assertStringContainsString('data-payment-status="pending"', $html);
        $this->assertStringContainsString('data-payment-status="accepted"', $html);
        $this->assertStringContainsString('data-payment-status="rejected"', $html);
        $this->assertStringContainsString('data-payment-sort', $html);
        $this->assertStringContainsString('data-payment-pagination', $html);
        $this->assertStringContainsString('3 pembayaran', $html);

        // Data pembayaran tetap lengkap dalam kartu ringkas.
        $this->assertStringContainsString('Andi Wijaya', $html);
        $this->assertStringContainsString('A1', $html);
        $this->assertStringContainsString('Rp 1.000.000', $html);
        $this->assertStringContainsString('Transfer', $html);
        $this->assertStringContainsString('Budi Santoso', $html);
        $this->assertStringContainsString('01/12/2026', $html);
        $this->assertStringContainsString('01/12/2026 — 31/12/2026', $html);
        $this->assertStringContainsString('Buka bukti pembayaran Andi Wijaya', $html);
        $this->assertStringContainsString('Alasan penolakan (wajib)', $html);
        $this->assertStringContainsString('name="rejection_reason"', $html);
        $this->assertStringContainsString('Nominal tidak sesuai', $html);
        $this->assertStringContainsString('payment-history-note-danger', $html);
        $this->assertStringContainsString('bi-x-circle-fill', $html);
        $this->assertStringContainsString('payment-history-note-success', $html);
        $this->assertStringContainsString('Diterima 09/12/2026 19:16', $html);
        $this->assertStringContainsString('Admin Demo', $html);
        $this->assertStringContainsString('data-confirm="Tolak pembayaran ini?"', $html);
        $this->assertStringContainsString('data-confirm="Verifikasi (terima) pembayaran ini? Nominal dicocokkan."', $html);

        $stats = $response->viewData('paymentStats');
        $this->assertSame(3, $stats['total']);
        $this->assertSame(1, $stats['pending']);
        $this->assertSame(1, $stats['accepted']);
        $this->assertSame(1, $stats['rejected']);
        $this->assertSame(1_000_000.0, $stats['pending_amount']);
        $this->assertSame(500_000.0, $stats['accepted_amount']);
        $this->assertSame(250_000.0, $stats['rejected_amount']);
        $this->assertSame(1_750_000.0, $stats['total_amount']);
    }

    /** @test */
    public function rejection_reason_validation_message_is_rendered(): void
    {
        $payment = $this->payment(Payment::STATUS_PENDING, 1_000_000);

        $this->actingAs($this->admin)
            ->from(route('admin.pembayaran.index'))
            ->post(route('admin.pembayaran.reject', $payment), ['rejection_reason' => ''])
            ->assertSessionHasErrors('rejection_reason')
            ->assertRedirect(route('admin.pembayaran.index'));

        $html = $this->actingAs($this->admin)->get(route('admin.pembayaran.index'))->assertOk()->getContent();

        $this->assertStringContainsString('alert-danger', $html);
        $this->assertStringContainsString('is-invalid', $html);
    }

    /** @test */
    public function rejection_feedback_uses_warning_style_instead_of_success_green(): void
    {
        $html = $this->actingAs($this->admin)
            ->withSession(['status' => 'Pembayaran ditolak.', 'status_type' => 'warning'])
            ->get(route('admin.pembayaran.index'))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('alert-warning', $html);
        $this->assertStringContainsString('bi-exclamation-triangle', $html);
        $this->assertStringNotContainsString('alert-success', $html);
    }

    /** @param array<string, mixed> $attrs */
    protected function payment(string $status, int $amount, array $attrs = []): Payment
    {
        $user = User::factory()->tenant()->create();
        $resident = Resident::factory()->create([
            'room_id' => $this->room->id,
            'user_id' => $user->id,
        ]);
        $invoice = Invoice::factory()->create([
            'resident_id' => $resident->id,
            'total_amount' => $amount,
            'rent_amount' => $amount,
        ]);

        return Payment::factory()->create(array_merge([
            'invoice_id' => $invoice->id,
            'user_id' => $user->id,
            'amount' => $amount,
            'status' => $status,
        ], $attrs));
    }
}
