<?php

namespace Tests\Feature;

use App\Models\Building;
use App\Models\Complaint;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Resident;
use App\Models\Room;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class TenantDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected User $tenant;

    protected Room $room;

    protected Resident $resident;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = User::factory()->tenant()->create();
        $this->room = Room::factory()->create(['building_id' => Building::factory()->create()->id, 'number' => 'A01', 'monthly_rent' => 1000000, 'status' => Room::STATUS_OCCUPIED]);
        $this->resident = Resident::factory()->create(['room_id' => $this->room->id, 'user_id' => $this->tenant->id, 'status' => Resident::STATUS_ACTIVE, 'start_date' => '2026-01-01']);
    }

    /** @test */
    public function guests_and_non_tenant_cannot_access(): void
    {
        $this->get(route('tenant.dashboard'))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->prospective()->create())->get(route('tenant.dashboard'))->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->get(route('tenant.dashboard'))->assertForbidden();
    }

    /** @test */
    public function dashboard_shows_room_active_invoice_history_complaints_notifications_and_alert(): void
    {
        Invoice::factory()->create([
            'resident_id' => $this->resident->id,
            'status' => Invoice::STATUS_PAID,
            'period_start' => '2026-01-01',
            'period_end' => '2026-02-01',
            'issue_date' => '2026-01-01',
            'due_date' => '2026-01-06',
        ]);
        $invoice = Invoice::factory()->create(['resident_id' => $this->resident->id, 'total_amount' => 1000000, 'rent_amount' => 1000000,
            'status' => Invoice::STATUS_UNPAID, 'due_date' => Carbon::today()->addDay()->format('Y-m-d'),
            'period_start' => '2026-02-01', 'period_end' => '2026-03-01', 'issue_date' => '2026-02-01']);
        Payment::factory()->create(['invoice_id' => $invoice->id, 'user_id' => $this->tenant->id, 'status' => 'accepted', 'amount' => 1000000, 'method' => 'transfer', 'paid_at' => '2026-01-02']);
        Complaint::factory()->create(['room_id' => $this->room->id, 'user_id' => $this->tenant->id, 'title' => 'AC rusak']);
        app(NotificationService::class)->send($this->tenant, 'test', 'Notif X', 'Pesan');

        $response = $this->actingAs($this->tenant)->get(route('tenant.dashboard'));

        $response->assertOk()
            ->assertSee('Dashboard Penghuni')
            ->assertSee('kost-dashboard-hero', false)
            ->assertSee('<details class="tenant-dashboard-activity">', false)
            ->assertSee('Aktivitas lainnya')
            ->assertSee('Detail kamar')
            ->assertSee('tenant-dashboard-panel-heading', false)
            ->assertSee('tenant-dashboard-room-facts', false)
            ->assertSee('tenant-dashboard-invoice-summary', false)
            ->assertSee('<details class="tenant-dashboard-room-details tenant-dashboard-invoice-details">', false)
            ->assertSee('Detail tagihan')
            ->assertSee('tenant-dashboard-table', false)
            ->assertSee('Ruang penghuni')
            ->assertSee('Kamar')->assertSee('A01')
            ->assertSee('Rp 1.000.000')
            ->assertSee('Tagihan aktif')
            ->assertSee('Pengingat jatuh tempo')        // alert jatuh tempo (H-1)
            ->assertSee('Riwayat pembayaran ringkas')
            ->assertSee('Transfer')
            ->assertSee('Keluhan')->assertSee('AC rusak')
            ->assertSee('Notifikasi terbaru')->assertSee('Notif X')
            // navbar penghuni
            ->assertSee('Pembayaran')->assertSee('Riwayat transaksi')->assertSee('Notifikasi');
    }

    /** @test */
    public function payment_section_and_first_invoice_are_available_on_dashboard(): void
    {
        $user = User::factory()->tenant()->create();
        $room = Room::factory()->create(['monthly_rent' => 1250000, 'status' => Room::STATUS_OCCUPIED]);
        $resident = Resident::factory()->create([
            'room_id' => $room->id,
            'user_id' => $user->id,
            'status' => Resident::STATUS_ACTIVE,
            'start_date' => Carbon::today()->addDays(7)->format('Y-m-d'),
        ]);

        $response = $this->actingAs($user)->get(route('tenant.dashboard'));

        $invoice = Invoice::query()->where('resident_id', $resident->id)->firstOrFail();

        $response->assertOk()
            ->assertSee('Pembayaran')
            ->assertSee('Bayar tagihan sebelum masuk kamar')
            ->assertSee('Bayar tagihan pertama')
            ->assertSee(route('tenant.payments.create', $invoice), false)
            ->assertSee('Rp 1.250.000')
            ->assertSee('Belum dibayar');

        $this->get(route('tenant.dashboard'))->assertOk();
        $this->assertSame(1, Invoice::query()->where('resident_id', $resident->id)->count());
    }

    /** @test */
    public function payment_button_is_hidden_while_payment_is_menunggu_verifikasi(): void
    {
        $user = User::factory()->tenant()->create();
        $room = Room::factory()->create(['status' => Room::STATUS_OCCUPIED]);
        $resident = Resident::factory()->create([
            'room_id' => $room->id,
            'user_id' => $user->id,
            'status' => Resident::STATUS_ACTIVE,
            'start_date' => Carbon::today()->format('Y-m-d'),
        ]);

        $this->actingAs($user)->get(route('tenant.dashboard'))->assertOk();
        $invoice = Invoice::query()->where('resident_id', $resident->id)->firstOrFail();

        Payment::factory()->create([
            'invoice_id' => $invoice->id,
            'user_id' => $user->id,
            'status' => Payment::STATUS_PENDING,
            'amount' => $invoice->total_amount,
        ]);

        $this->actingAs($user)->get(route('tenant.dashboard'))->assertOk()
            ->assertSee('Menunggu verifikasi')
            ->assertDontSee('Bayar / kirim bukti')
            ->assertDontSee(route('tenant.payments.create', $invoice), false);
    }

    /** @test */
    public function shows_overdue_alert_when_overdue(): void
    {
        Invoice::factory()->create([
            'resident_id' => $this->resident->id,
            'status' => Invoice::STATUS_PAID,
            'period_start' => '2026-01-01',
            'period_end' => '2026-02-01',
            'issue_date' => '2026-01-01',
            'due_date' => '2026-01-06',
        ]);
        Invoice::factory()->create(['resident_id' => $this->resident->id, 'total_amount' => 1000000,
            'status' => Invoice::STATUS_UNPAID, 'due_date' => Carbon::today()->subDay()->format('Y-m-d'),
            'period_start' => '2026-02-01', 'period_end' => '2026-03-01', 'issue_date' => '2026-02-01', 'rent_amount' => 1000000]);

        $this->actingAs($this->tenant)->get(route('tenant.dashboard'))->assertOk()->assertSee('Tagihan terlambat');
    }

    /** @test */
    public function only_shows_own_data(): void
    {
        $other = User::factory()->tenant()->create();
        Complaint::factory()->create(['room_id' => $this->room->id, 'user_id' => $other->id, 'title' => 'Keluhan Orang Lain']);

        $this->actingAs($this->tenant)->get(route('tenant.dashboard'))->assertOk()
            ->assertSee('tenant-dashboard-panel', false)
            ->assertSee('Belum ada keluhan')
            ->assertDontSee('Keluhan Orang Lain');
    }
}
