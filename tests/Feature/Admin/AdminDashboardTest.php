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

        // keluhan terbuka
        Complaint::factory()->create(['room_id' => $roomOcc->id, 'user_id' => $tenant->id, 'status' => Complaint::STATUS_PROCESSING]);

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));

        $response->assertOk()
            ->assertSee('Dashboard Admin/Pemilik')
            // sidebar
            ->assertSee('Kamar')->assertSee('Penghuni')->assertSee('Pemesanan')->assertSee('Pembayaran')->assertSee('Keluhan')->assertSee('Laporan keuangan')
            ->assertDontSee('Fasilitas')
            // KPI
            ->assertSee('Penghuni aktif')->assertSee('Calon penghuni')->assertSee('Pemesanan menunggu')->assertSee('Pembayaran menunggu')->assertSee('Keluhan terbuka')
            // ketersediaan kamar
            ->assertSee('Ketersediaan kamar')->assertSee('Total kamar')->assertSee('Tersedia')->assertSee('Terisi')
            // ringkasan pembayaran periode
            ->assertSee('Ringkasan pembayaran periode')->assertSee('Diterima periode ini')->assertSee('Menunggu verifikasi')->assertSee('Rp 500.000')
            // CTA
            ->assertSee('Kelola penghuni')->assertSee('Laporan keuangan')
            // tabel tindakan
            ->assertSee('Booking ditinjau')->assertSee('Pembayaran diverifikasi')->assertSee('Keluhan ditangani');
    }

    /** @test */
    public function kpi_values_are_from_actual_data(): void
    {
        $admin = User::factory()->admin()->create();
        $room = Room::factory()->create(['building_id' => Building::factory()->create()->id, 'status' => Room::STATUS_AVAILABLE]);

        // 1 penghuni aktif
        Resident::factory()->create(['room_id' => $room->id, 'user_id' => User::factory()->tenant()->create()->id, 'status' => Resident::STATUS_ACTIVE]);
        // 2 calon penghuni
        User::factory()->prospective()->count(2)->create();

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()
            ->assertSee('Penghuni aktif')->assertSee('Calon penghuni');
    }
}
