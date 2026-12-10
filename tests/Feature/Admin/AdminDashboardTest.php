<?php

namespace Tests\Feature\Admin;

use App\Models\Booking;
use App\Models\Building;
use App\Models\Complaint;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Resident;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function guests_and_non_admins_cannot_access(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->tenant()->create())->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs(User::factory()->prospective()->create())->get(route('admin.dashboard'))->assertForbidden();
    }

    /** @test */
    public function dashboard_shows_sidebar_kpi_room_availability_payment_summary_and_actions(): void
    {
        $admin = User::factory()->admin()->create();
        $tenant = User::factory()->tenant()->create();
        $prospective = User::factory()->prospective()->create();

        $building = Building::factory()->create()->id;
        $roomAvail = Room::factory()->create(['building_id' => $building, 'status' => Room::STATUS_AVAILABLE]);
        $roomOcc = Room::factory()->create(['building_id' => $building, 'status' => Room::STATUS_OCCUPIED]);
        $resident = Resident::factory()->create(['room_id' => $roomOcc->id, 'user_id' => $tenant->id, 'status' => Resident::STATUS_ACTIVE]);

        // booking pending
        Booking::factory()->create(['room_id' => $roomAvail->id, 'user_id' => $prospective->id, 'status' => Booking::STATUS_PENDING]);

        // payment pending + accepted periode ini
        $invoice = Invoice::factory()->create(['resident_id' => $resident->id, 'total_amount' => 1000000, 'status' => 'unpaid', 'due_date' => Carbon::today()->addDay()->format('Y-m-d')]);
        Payment::factory()->create(['invoice_id' => $invoice->id, 'user_id' => $tenant->id, 'status' => 'pending', 'amount' => 1000000, 'method' => 'transfer']);
        Payment::factory()->create(['invoice_id' => $invoice->id, 'user_id' => $tenant->id, 'status' => 'accepted', 'amount' => 500000, 'method' => 'transfer', 'paid_at' => Carbon::today()->format('Y-m-d')]);
        Payment::factory()->create([
            'invoice_id' => $invoice->id,
            'user_id' => $tenant->id,
            'status' => Payment::STATUS_REJECTED,
            'amount' => 250000,
            'method' => 'transfer',
            'rejection_reason' => 'Bukti tidak terbaca',
        ]);

        // keluhan terbuka
        Complaint::factory()->create(['room_id' => $roomOcc->id, 'user_id' => $tenant->id, 'status' => Complaint::STATUS_PROCESSING]);

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));

        $response->assertOk()
            ->assertSee('Dashboard')
            ->assertSee('Selamat datang, '.$admin->name)
            ->assertSee('kost-dashboard-hero', false)
            ->assertDontSee('<details class="admin-dashboard-overview">', false)
            ->assertSee('Ringkasan pengelolaan kost')
            // sidebar
            ->assertSee('Kamar')->assertSee('Penghuni')->assertSee('Pemesanan')->assertSee('Pembayaran')->assertSee('Keluhan')->assertSee('Laporan Keuangan')
            ->assertDontSee('Fasilitas')
            // ringkasan kamar dan pembayaran langsung terlihat
            ->assertSee('Ketersediaan kamar')->assertSee('Total kamar')
            ->assertSee('Ringkasan pembayaran')->assertSee('Pembayaran diterima periode ini')
            ->assertSee('Menunggu verifikasi')->assertSee('Tagihan belum lunas')
            ->assertSee('1 tagihan')
            ->assertSee('1 pembayaran ditolak.')
            ->assertSee('Status kamar: 1 tersedia, 1 terisi, 0 dipesan, 0 perbaikan dari 2 kamar', false)
            ->assertSee('Rp 500.000')
            ->assertSee('Penghuni aktif')->assertSee('Calon penghuni')->assertSee('Pemesanan menunggu')->assertSee('Keluhan terbuka')
            // CTA
            ->assertSee('Tambah kamar')->assertSee('Laporan Keuangan')
            ->assertSee('href="'.route('admin.penghuni.index').'#penghuni-terdaftar"', false)
            ->assertSee('href="'.route('admin.penghuni.index').'#calon-penghuni-terdaftar"', false)
            ->assertSee('href="'.route('admin.bookings.index').'"', false)
            ->assertSee('href="'.route('admin.pembayaran.index').'"', false)
            ->assertSee('href="'.route('admin.keluhan.index').'"', false)
            ->assertSee('href="'.route('admin.kamar.index').'"', false)
            ->assertSee('href="'.route('admin.invoices.index').'"', false)
            // tabel tindakan
            ->assertSee('Booking ditinjau')->assertSee('Pembayaran menunggu verifikasi')->assertSee('Keluhan ditangani')
            ->assertSee('kost-dashboard-queue-list', false)
            ->assertDontSee('table-responsive', false);

        $this->assertSame(1, $response->viewData('kpi')['activeResidents']);
        $this->assertSame(1, $response->viewData('kpi')['prospective']);
        $this->assertSame(1, $response->viewData('kpi')['pendingBookings']);
        $this->assertSame(1, $response->viewData('kpi')['openComplaints']);
    }

    /** @test */
    public function room_availability_counts_are_from_actual_data(): void
    {
        $admin = User::factory()->admin()->create();
        $building = Building::factory()->create();
        Room::factory()->create(['building_id' => $building->id, 'status' => Room::STATUS_AVAILABLE]);
        Room::factory()->create(['building_id' => $building->id, 'status' => Room::STATUS_OCCUPIED]);

        $response = $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();

        $this->assertSame(1, $response->viewData('roomCounts')['available']);
        $this->assertSame(2, $response->viewData('roomCounts')['total']);
    }

    /** @test */
    public function empty_action_queues_show_one_calm_empty_state(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()
            ->assertSee('Tidak ada yang perlu ditindaklanjuti.')
            ->assertDontSee('Booking ditinjau')
            ->assertDontSee('Pembayaran menunggu verifikasi')
            ->assertDontSee('Keluhan ditangani');
    }

    /** @test */
    public function dashboard_styles_keep_summary_and_follow_up_cards_responsive(): void
    {
        $css = file_get_contents(resource_path('css/app.css')) ?: '';

        foreach ([
            '.kost-dashboard .kost-kpi-card {'."\n    min-height: 7rem;",
            '.kost-dashboard-hero {'."\n    position: relative;",
            '.kost-dashboard-data-panel {',
            '.kost-dashboard-room-status-grid {',
            '.kost-dashboard-progress {',
            '.kost-dashboard-queue-panel:hover {',
            '@media (max-width: 991.98px) {'."\n    .kost-dashboard-hero",
            '@media (max-width: 575.98px) {'."\n    .kost-dashboard-hero",
        ] as $style) {
            $this->assertStringContainsString($style, $css, $style);
        }
    }
}
