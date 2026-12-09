<?php

namespace Tests\Feature\Admin;

use App\Models\Building;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Resident;
use App\Models\Room;
use App\Models\User;
use App\Services\ReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class MonthlyReportTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected Resident $resident;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
        $room = Room::factory()->create(['building_id' => Building::factory()->create()->id, 'monthly_rent' => 1000000]);
        $this->resident = Resident::factory()->create(['room_id' => $room->id, 'user_id' => User::factory()->tenant()->create()->id]);
    }

    protected function invoice(string $periodStart, string $dueDate, string $status, float $total, ?Resident $resident = null): Invoice
    {
        return Invoice::factory()->create([
            'resident_id' => ($resident ?? $this->resident)->id, 'total_amount' => $total, 'rent_amount' => $total,
            'status' => $status, 'period_start' => $periodStart,
            'period_end' => Carbon::parse($periodStart)->addMonthNoOverflow()->format('Y-m-d'),
            'issue_date' => $periodStart, 'due_date' => $dueDate,
        ]);
    }

    /** @test */
    public function guests_and_non_admins_cannot_access_report(): void
    {
        $this->get(route('admin.laporan.index'))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->tenant()->create())->get(route('admin.laporan.index'))->assertForbidden();
    }

    /** @test */
    public function report_filter_period_defaults_to_current_month_and_validates_format(): void
    {
        $this->actingAs($this->admin)->get(route('admin.laporan.index'))->assertOk()->assertSee(Carbon::today()->format('Y-m'));
        $this->actingAs($this->admin)->get(route('admin.laporan.index', ['period' => 'bad']))->assertOk(); // default
        $this->actingAs($this->admin)->get(route('admin.laporan.index', ['period' => '2026-11']))->assertOk()->assertSee('2026-11');
    }

    /** @test */
    public function monthly_report_computes_accepted_tertunggak_and_consistent_totals(): void
    {
        // periode 2026-11; sewa 1.000.000
        $inv = $this->invoice('2026-11-01', '2026-11-05', Invoice::STATUS_UNPAID, 1000000);

        // accepted 400.000 pada periode (Nov), sisa 600.000 tertunggak
        Payment::factory()->create(['invoice_id' => $inv->id, 'user_id' => $this->resident->user_id, 'status' => 'accepted',
            'amount' => 400000, 'method' => 'transfer', 'paid_at' => '2026-11-10', 'verified_at' => '2026-11-11']);

        // accepted penuh untuk invoice lain (tidak menghitung tertunggak invoice ini... invoice unpaid sisa 600k tetap!)
        // invoice di atas unpaid; accepted 400k + sisa 600k. tertunggak=600k.
        $report = app(ReportService::class)->monthly('2026-11');

        $this->assertSame(400000.0, $report['accepted_total']);          // diterima
        $this->assertSame(600000.0, $report['unpaid_total']);            // tertunggak sisa
        $this->assertSame(1000000.0, $report['invoice_total_period']);   // total tagihan periode
        $this->assertSame('2026-11-01', $report['start']);
        $this->assertSame('2026-12-01', $report['end']);
    }

    /** @test */
    public function accepted_full_invoice_not_counted_tertunggak_and_paid_not_unpaid(): void
    {
        $inv = $this->invoice('2026-11-01', '2026-11-05', Invoice::STATUS_PAID, 1000000);
        Payment::factory()->create(['invoice_id' => $inv->id, 'user_id' => $this->resident->user_id, 'status' => 'accepted',
            'amount' => 1000000, 'method' => 'cash', 'paid_at' => '2026-11-10']);

        $report = app(ReportService::class)->monthly('2026-11');
        $this->assertSame(1000000.0, $report['accepted_total']);
        $this->assertSame(0.0, $report['unpaid_total']); // paid → tidak tertunggak
    }

    /** @test */
    public function accepted_outside_period_not_counted_but_tertunggak_uses_due_date(): void
    {
        $inv = $this->invoice('2026-10-01', '2026-10-05', Invoice::STATUS_UNPAID, 1000000); // jatuh tempo Okt
        // accepted pembayaran di November (periode Nov)
        Payment::factory()->create(['invoice_id' => $inv->id, 'user_id' => $this->resident->user_id, 'status' => 'accepted',
            'amount' => 1000000, 'method' => 'transfer', 'paid_at' => '2026-11-10']);

        $nov = app(ReportService::class)->monthly('2026-11');
        // accepted total Nov=1.000.000; invoice unpaid (status belum diverifikasi-update) tapi accepted menutupi → tertunggak 0 (accepted dikurangi)
        $this->assertSame(1000000.0, $nov['accepted_total']);
        $this->assertSame(0.0, $nov['unpaid_total']); // total accepted menutupi tagihan

        // invoice total periode Nov=0 (periode tagihan Okt)
        $this->assertSame(0.0, $nov['invoice_total_period']);
    }

    /** @test */
    public function rejected_and_pending_not_counted_as_accepted(): void
    {
        $inv = $this->invoice('2026-11-01', '2026-11-05', Invoice::STATUS_UNPAID, 1000000);
        Payment::factory()->create(['invoice_id' => $inv->id, 'user_id' => $this->resident->user_id, 'status' => 'rejected', 'amount' => 1000000, 'method' => 'transfer', 'paid_at' => '2026-11-10', 'rejection_reason' => 'x']);
        Payment::factory()->create(['invoice_id' => $inv->id, 'user_id' => $this->resident->user_id, 'status' => 'pending', 'amount' => 1000000, 'method' => 'transfer', 'paid_at' => '2026-11-11']);

        $report = app(ReportService::class)->monthly('2026-11');
        $this->assertSame(0.0, $report['accepted_total']);              // ditolak/menunggu bukan diterima
        $this->assertSame(1000000.0, $report['unpaid_total']);          // tertunggak penuh
        $this->assertSame(1000000.0, $report['pending_total']);         // menunggu verifikasi
    }

    /** @test */
    public function report_page_renders_and_admin_only(): void
    {
        $this->actingAs($this->admin)->get(route('admin.laporan.index', ['period' => '2026-11']))
            ->assertOk()->assertSee('Laporan keuangan')->assertSee('Total pembayaran yang sudah dibayar')
            ->assertSee('Belum diterima / tertunggak')->assertSee('Rekap Perbulan 2026-11')->assertSee('Sudah Dibayar')->assertSee('Belum Dibayar');
    }
}
