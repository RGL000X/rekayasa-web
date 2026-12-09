<?php

namespace Tests\Feature\Admin;

use App\Models\Building;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Resident;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class DashboardReportLayoutTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected Room $room;

    protected User $tenant;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
        $this->tenant = User::factory()->tenant()->create();
        $this->room = Room::factory()->create(['building_id' => Building::factory()->create()->id]);
    }

    /** @test */
    public function print_styles_target_official_a4_landscape_report_with_repeated_headers_and_unbroken_rows(): void
    {
        $css = file_get_contents(resource_path('css/reports.css')) ?: '';

        foreach ([
            '@media print',
            '@page',
            'size: A4 landscape',
            'margin:',
            '.report-filter',
            '.kost-sidebar',
            '.kost-topbar',
            '.report-title',
            '.report-table thead { display: table-header-group; }',
            '.report-table tbody tr { break-inside: avoid; page-break-inside: avoid; }',
            '.report-table tbody tr:nth-child(even)',
            '.report-table .report-number { text-align: right;',
            '.report-table thead th',
            '@bottom-center',
            'counter(page)',
            'counter(pages)',
        ] as $needle) {
            $this->assertStringContainsString($needle, $css, $needle);
        }
    }

    /** @test */
    public function financial_report_uses_professional_tables_and_keeps_all_fields_with_dynamic_tools(): void
    {
        $resident = Resident::factory()->create(['room_id' => $this->room->id, 'user_id' => $this->tenant->id]);
        $invoice = Invoice::factory()->create([
            'resident_id' => $resident->id,
            'total_amount' => 1000000,
            'rent_amount' => 1000000,
            'status' => Invoice::STATUS_UNPAID,
            'period_start' => Carbon::today()->startOfMonth()->format('Y-m-d'),
            'period_end' => Carbon::today()->endOfMonth()->format('Y-m-d'),
        ]);
        Payment::factory()->create([
            'invoice_id' => $invoice->id,
            'user_id' => $this->tenant->id,
            'status' => Payment::STATUS_ACCEPTED,
            'amount' => 400000,
            'method' => Payment::METHOD_TRANSFER,
            'paid_at' => Carbon::today(),
            'sender_name' => 'Pengirim Laporan',
        ]);

        $period = Carbon::today()->format('Y-m');
        $html = $this->actingAs($this->admin)
            ->get(route('admin.laporan.index', ['type' => 'monthly', 'period' => $period]))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('<table', $html);
        $this->assertStringContainsString('table-responsive', $html);
        $this->assertStringContainsString('report-table', $html);
        $this->assertStringContainsString('report-table-paid', $html);
        $this->assertStringContainsString('report-table-unpaid', $html);
        $this->assertStringContainsString('report-number', $html);
        $this->assertStringContainsString('LAPORAN KEUANGAN E-M-KOST', $html);
        $this->assertStringContainsString('data-dynamic-list', $html);
        $this->assertStringContainsString('data-dynamic-list-search', $html);
        $this->assertStringContainsString('data-dynamic-list-status-filters', $html);
        $this->assertStringContainsString('data-dynamic-list-sort', $html);
        $this->assertStringContainsString('Ringkasan Keuangan', $html);
        $this->assertStringContainsString('Rekap Pembayaran', $html);
        $this->assertStringContainsString('Sudah Dibayar', $html);
        $this->assertStringContainsString('Tagihan Belum Dibayar', $html);
        $this->assertStringContainsString('Belum Dibayar', $html);
        $this->assertStringContainsString('Ringkasan Akhir', $html);

        foreach (['Total Pembayaran Diterima', 'Total Tunggakan', 'Menunggu Verifikasi', 'Pembayaran Ditolak', 'Total tagihan periode', 'Total pembayaran diterima', 'Total pembayaran tertunggak', 'Total tagihan belum dibayar'] as $field) {
            $this->assertStringContainsString($field, $html, $field);
        }

        foreach (['No.', 'Nama Penghuni', 'Kamar', 'No. Tagihan', 'Bulan Tagihan', 'Tanggal Pembayaran', 'Metode Pembayaran', 'Nominal Pembayaran', 'Total Tagihan', 'Sudah Dibayar', 'Sisa Pembayaran', 'Nominal Belum Bayar', 'Jatuh Tempo', 'Status', 'Tagihan Ke', 'Bulan', 'Sudah Dibayar', 'Pengirim'] as $field) {
            $this->assertStringContainsString($field, $html, $field);
        }

        $this->assertStringContainsString('Pengirim Laporan', $html);
        $this->assertStringContainsString('Rp 600.000', $html);
        $this->assertStringContainsString('window.print()', $html);
        $this->assertStringContainsString(e(route('admin.laporan.export', ['type' => 'monthly', 'period' => $period])), $html);
    }
}
