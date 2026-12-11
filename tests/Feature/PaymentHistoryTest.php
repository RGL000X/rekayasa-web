<?php

namespace Tests\Feature;

use App\Http\Controllers\PaymentController;
use App\Models\Building;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Resident;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentHistoryTest extends TestCase
{
    use RefreshDatabase;

    protected User $tenant;

    protected User $other;

    protected Invoice $invoice;

    protected Resident $resident;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = User::factory()->tenant()->create();
        $this->other = User::factory()->tenant()->create();
        $room = Room::factory()->create(['building_id' => Building::factory()->create()->id, 'monthly_rent' => 1000000]);
        $this->resident = Resident::factory()->create(['room_id' => $room->id, 'user_id' => $this->tenant->id]);
        $this->invoice = Invoice::factory()->create(['resident_id' => $this->resident->id, 'total_amount' => 1000000, 'rent_amount' => 1000000, 'status' => Invoice::STATUS_UNPAID, 'due_date' => now()->addDays(5)->format('Y-m-d')]);
    }

    /** @test */
    public function guests_and_non_tenant_cannot_view_payments_or_history(): void
    {
        $this->get(route('tenant.payments'))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->prospective()->create())->get(route('tenant.payments'))->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->get(route('tenant.payments'))->assertForbidden();
        $this->actingAs($this->tenant)->get(route('tenant.riwayat'))->assertOk();
    }

    /** @test */
    public function shows_only_own_invoices_and_transactions(): void
    {
        // tagihan milik sendiri
        // tagihan user lain (tidak boleh muncul)
        $otherResident = Resident::factory()->create(['user_id' => $this->other->id, 'room_id' => $this->resident->room_id]);
        Invoice::factory()->create(['resident_id' => $otherResident->id, 'total_amount' => 999999]);
        Payment::factory()->create(['invoice_id' => $this->invoice->id, 'user_id' => $this->tenant->id, 'amount' => 1000000, 'status' => Payment::STATUS_ACCEPTED]);
        Payment::factory()->create(['invoice_id' => $this->invoice->id, 'user_id' => $this->other->id, 'amount' => 5, 'status' => Payment::STATUS_ACCEPTED]); // user lain

        $this->actingAs($this->tenant)->get(route('tenant.payments'))->assertOk()
            ->assertSee('tenant-payments-page', false)
            ->assertSee('<details class="page-summary-disclosure">', false)
            ->assertSee('payment-kpis', false)
            ->assertSee('payment-card', false)
            ->assertSee('payment-card-summary', false)
            ->assertSee('Daftar tagihan')
            ->assertSee('Jatuh tempo')
            ->assertSee('Rp 1.000.000')->assertDontSee('Rp 999.999');

        $this->actingAs($this->tenant)->get(route('tenant.riwayat'))->assertOk()
            ->assertSee('tenant-history-page', false)
            ->assertSee('<details class="page-summary-disclosure">', false)
            ->assertSee('payment-kpis', false)
            ->assertSee('tenant-history-card', false)
            ->assertSee('Total pembayaran')
            ->assertSee('Diterima')
            ->assertSee('Rp 1.000.000')->assertDontSee('Rp 5', false);
    }

    /** @test */
    public function empty_payments_page_shows_a_helpful_empty_state(): void
    {
        $this->invoice->delete();

        $this->actingAs($this->tenant)->get(route('tenant.payments'))
            ->assertOk()
            ->assertSee('kost-dashboard-empty', false)
            ->assertSee('Belum ada tagihan')
            ->assertSee(route('tenant.dashboard'), false);

        $this->actingAs($this->tenant)->get(route('tenant.riwayat'))->assertOk()
            ->assertSee('tenant-history-empty', false)
            ->assertSee('Belum ada transaksi')
            ->assertSee(route('tenant.payments'), false);
    }

    /** @test */
    public function pending_payment_shows_verification_state_instead_of_another_pay_action(): void
    {
        Payment::factory()->create([
            'invoice_id' => $this->invoice->id,
            'user_id' => $this->tenant->id,
            'status' => Payment::STATUS_PENDING,
        ]);

        $this->actingAs($this->tenant)->get(route('tenant.payments'))
            ->assertOk()
            ->assertSee('kost-status-badge kost-status-badge-warning payment-status-badge', false)
            ->assertSee('Pembayaran menunggu verifikasi')
            ->assertSee('Konfirmasi sudah dikirim dan sedang diperiksa admin.')
            ->assertDontSee(route('tenant.payments.create', $this->invoice), false)
            ->assertDontSee('Tidak ada denda otomatis.');
    }

    /** @test */
    public function invoice_status_belum_dibayar_menunggu_verifikasi_lunas_terlambat_ditolak(): void
    {
        // belum dibayar
        $this->assertSame('belum_dibayar', app(PaymentController::class)->invoiceStatus($this->invoice->load('payments')));

        // menunggu verifikasi
        Payment::factory()->create(['invoice_id' => $this->invoice->id, 'user_id' => $this->tenant->id, 'status' => Payment::STATUS_PENDING]);
        $this->assertSame('menunggu_verifikasi', app(PaymentController::class)->invoiceStatus($this->invoice->fresh()->load('payments')));
    }

    /** @test */
    public function invoice_status_paid_is_lunas(): void
    {
        $this->invoice->update(['status' => Invoice::STATUS_PAID]);
        $this->assertSame('lunas', app(PaymentController::class)->invoiceStatus($this->invoice->fresh()->load('payments')));
    }

    /** @test */
    public function invoice_status_terlambat_when_overdue_unpaid(): void
    {
        $this->invoice->update(['due_date' => now()->subDay()->format('Y-m-d'), 'status' => Invoice::STATUS_UNPAID]);
        $this->assertSame('terlambat', app(PaymentController::class)->invoiceStatus($this->invoice->fresh()->load('payments')));
    }

    /** @test */
    public function invoice_status_ditolak_when_payment_rejected(): void
    {
        Payment::factory()->create(['invoice_id' => $this->invoice->id, 'user_id' => $this->tenant->id, 'status' => Payment::STATUS_REJECTED, 'rejection_reason' => 'x']);
        $this->assertSame('ditolak', app(PaymentController::class)->invoiceStatus($this->invoice->fresh()->load('payments')));
    }

    /** @test */
    public function riwayat_shows_payment_statuses_and_rejection_reason(): void
    {
        Payment::factory()->create(['invoice_id' => $this->invoice->id, 'user_id' => $this->tenant->id, 'status' => Payment::STATUS_REJECTED, 'rejection_reason' => 'Bukti tidak sesuai', 'amount' => 1000000, 'method' => 'transfer', 'paid_at' => '2026-12-01']);

        $this->actingAs($this->tenant)->get(route('tenant.riwayat'))->assertOk()
            ->assertSee('Ditolak')->assertSee('Bukti tidak sesuai')->assertSee('Transfer');
    }
}
