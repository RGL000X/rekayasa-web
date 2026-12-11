<?php

namespace Tests\Feature\Admin;

use App\Models\Building;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Resident;
use App\Models\Room;
use App\Models\User;
use App\Services\ReportExcelService;
use App\Services\ReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;
use ZipArchive;

class ReportPeriodsAndExcelTest extends TestCase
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

    protected function invoice(string $periodStart, float $total = 1000000, string $status = Invoice::STATUS_UNPAID): Invoice
    {
        return Invoice::factory()->create([
            'resident_id' => $this->resident->id,
            'total_amount' => $total,
            'rent_amount' => $total,
            'status' => $status,
            'period_start' => $periodStart,
            'period_end' => Carbon::parse($periodStart)->addMonthNoOverflow()->format('Y-m-d'),
            'issue_date' => $periodStart,
            'due_date' => Carbon::parse($periodStart)->addDays(5)->format('Y-m-d'),
        ]);
    }

    /** @test */
    public function perminggu_perbulan_per_6_bulan_dan_pertahun_are_supported(): void
    {
        $reports = app(ReportService::class);

        $this->assertSame(['weekly', 'monthly', 'six_months', 'yearly'], ReportService::TYPES);
        $this->assertSame('Perminggu', ReportService::PERIOD_LABELS['weekly']);
        $this->assertSame('Perbulan', ReportService::PERIOD_LABELS['monthly']);
        $this->assertSame('Per 6 Bulan', ReportService::PERIOD_LABELS['six_months']);
        $this->assertSame('Pertahun', ReportService::PERIOD_LABELS['yearly']);

        $weekly = $reports->forPeriod('weekly', '2026-W50');
        $this->assertSame('weekly', $weekly['type']);
        $this->assertSame('2026-12-07', $weekly['start']);
        $this->assertSame('2026-12-14', $weekly['end']);
        $this->assertSame('2026-12-13', $weekly['inclusive_end']);

        $monthly = $reports->forPeriod('monthly', '2026-12');
        $this->assertSame('2026-12-01', $monthly['start']);
        $this->assertSame('2027-01-01', $monthly['end']);

        $sixMonths = $reports->forPeriod('six_months', '2026-12');
        $this->assertSame('2026-12-01', $sixMonths['start']);
        $this->assertSame('2027-06-01', $sixMonths['end']);

        $yearly = $reports->forPeriod('yearly', '2026');
        $this->assertSame('2026-01-01', $yearly['start']);
        $this->assertSame('2027-01-01', $yearly['end']);
    }

    /** @test */
    public function rendered_report_offers_all_periods_print_and_excel(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.laporan.index', ['type' => 'six_months', 'period' => '2026-12']));

        $response->assertOk()
            ->assertSee('Perminggu')
            ->assertSee('Perbulan')
            ->assertSee('Per 6 Bulan')
            ->assertSee('Pertahun')
            ->assertSee('Per 6 Bulan 2026-12')
            ->assertSee('Excel')
            ->assertSee('Cetak')
            ->assertSee('window.print()', false)
            ->assertSee('Ekspor laporan')
            ->assertDontSee('Bagikan + notifikasi')
            ->assertSee('data-kost-month-picker', false)
            ->assertSee('data-kost-month-picker-trigger', false)
            ->assertSee('aria-controls="periodPickerCalendar"', false)
            ->assertDontSee('data-kost-month-picker-apply', false)
            ->assertSee('value="2026-12"', false)
            ->assertSee('Des 2026')
            ->assertSee('visually-hidden', false)
            ->assertDontSee('Periode (YYYY-MM)')
            ->assertSee(route('admin.laporan.export', ['type' => 'six_months', 'period' => '2026-12']));
    }

    /** @test */
    public function weekly_report_uses_iso_week_value_for_the_custom_week_picker(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.laporan.index', ['type' => 'weekly', 'period' => '2026-W50']))
            ->assertOk()
            ->assertSee('type="week" name="period" id="period" value="2026-W50"', false);
    }

    /** @test */
    public function unpaid_report_shows_nominal_belum_bayar_bulan_and_tagihan_ke(): void
    {
        $invoice = $this->invoice('2026-12-01', 1000000);
        Payment::factory()->create([
            'invoice_id' => $invoice->id,
            'user_id' => $this->resident->user_id,
            'status' => Payment::STATUS_ACCEPTED,
            'amount' => 400000,
            'method' => Payment::METHOD_TRANSFER,
            'paid_at' => '2026-12-10',
        ]);

        $report = app(ReportService::class)->forPeriod('monthly', '2026-12');
        $item = collect($report['unpaid_items'])->firstWhere('invoice_id', $invoice->id);

        $this->assertNotNull($item);
        $this->assertSame(600000.0, $item['nominal_belum_bayar']);
        $this->assertSame(600000.0, $item['remaining_amount']);
        $this->assertSame(400000.0, $item['accepted_amount']);
        $this->assertSame(1000000.0, $item['total_amount']);
        $this->assertSame('12/2026', $item['month']);
        $this->assertSame('12/2026', $item['bulan']);
        $this->assertSame(1, $item['invoice_sequence']);
        $this->assertSame(1, $item['tagihan_ke']);
        $this->assertSame(1, $item['invoice_no']);
        $this->assertSame('Terlambat', $item['status']);

        $rendered = $this->actingAs($this->admin)->get(route('admin.laporan.index', ['type' => 'monthly', 'period' => '2026-12']));
        $rendered->assertOk()
            ->assertSee('Nominal Belum Bayar')
            ->assertSee('Bulan')
            ->assertSee('Tagihan Ke')
            ->assertSee('Rp 600.000')
            ->assertSee('12/2026');
    }

    /** @test */
    public function excel_file_contains_summary_sudah_dibayar_and_belum_dibayar_with_unpaid_details(): void
    {
        $invoice = $this->invoice('2026-12-01', 1000000);
        $paidInvoice = $this->invoice('2026-11-01', 500000, Invoice::STATUS_PAID);
        $paidAt = Carbon::parse('2026-12-10');
        Payment::factory()->create([
            'invoice_id' => $invoice->id,
            'user_id' => $this->resident->user_id,
            'status' => Payment::STATUS_ACCEPTED,
            'amount' => 400000,
            'method' => Payment::METHOD_TRANSFER,
            'paid_at' => $paidAt,
            'sender_name' => 'Penghuni Demo',
        ]);
        Payment::factory()->create([
            'invoice_id' => $paidInvoice->id,
            'user_id' => $this->resident->user_id,
            'status' => Payment::STATUS_ACCEPTED,
            'amount' => 500000,
            'method' => Payment::METHOD_CASH,
            'paid_at' => '2026-12-11',
        ]);

        $report = app(ReportService::class)->forPeriod('monthly', '2026-12');
        $path = app(ReportExcelService::class)->create($report);

        try {
            $this->assertFileExists($path);
            $this->assertStringEndsWith('.xlsx', $path);

            $zip = new ZipArchive;
            $this->assertTrue($zip->open($path));

            $workbook = $zip->getFromName('xl/workbook.xml');
            $summary = $zip->getFromName('xl/worksheets/sheet1.xml');
            $paid = $zip->getFromName('xl/worksheets/sheet2.xml');
            $unpaid = $zip->getFromName('xl/worksheets/sheet3.xml');
            $styles = $zip->getFromName('xl/styles.xml');
            $zip->close();

            $this->assertStringContainsString('Ringkasan Keuangan', $workbook);
            $this->assertStringContainsString('Rekap Pembayaran', $workbook);
            $this->assertStringContainsString('Tagihan Belum Dibayar', $workbook);

            foreach ([$workbook, $summary, $paid, $unpaid, $styles] as $xml) {
                $this->assertNotFalse(simplexml_load_string($xml));
            }

            $this->assertStringContainsString('fullCalcOnLoad="1"', $workbook);
            $this->assertStringContainsString('FF144272', $styles);
            $this->assertStringContainsString('FFFFFFFF', $styles);
            $this->assertStringContainsString('<patternFill patternType="solid"><fgColor rgb="FFF8FAFC"/>', $styles);
            $this->assertStringContainsString('formatCode="&quot;Rp&quot; #,##0"', $styles);
            $this->assertStringContainsString('formatCode="DD-MM-YYYY"', $styles);
            $this->assertStringContainsString('<dxfs count="3">', $styles);
            $this->assertStringContainsString('applyBorder="1"', $styles);

            $this->assertStringContainsString('Total pembayaran yang sudah dibayar', $summary);
            $this->assertStringContainsString('Belum diterima / tertunggak', $summary);

            $this->assertStringContainsString('Penghuni Demo', $paid);
            $this->assertStringContainsString('Tanggal', $paid);
            $this->assertStringContainsString('Nominal', $paid);
            $this->assertStringContainsString('<pane ySplit="1"', $paid);
            $this->assertStringContainsString('<autoFilter ref="A1:I', $paid);
            $this->assertStringContainsString('<f>SUM(I2:I', $paid);
            $this->assertStringContainsString('<cols>', $paid);
            $this->assertStringContainsString('10-12-2026', $paid);

            $this->assertStringContainsString('Penghuni', $unpaid);
            $this->assertStringContainsString('Nominal Belum Bayar', $unpaid);
            $this->assertStringContainsString('Bulan', $unpaid);
            $this->assertStringContainsString('Tagihan Ke', $unpaid);
            $this->assertStringContainsString('No. Tagihan', $unpaid);
            $this->assertStringContainsString('12/2026', $unpaid);
            $this->assertStringContainsString('<pane ySplit="1"', $unpaid);
            $this->assertStringContainsString('<autoFilter ref="A1:L', $unpaid);
            $this->assertStringContainsString('<conditionalFormatting', $unpaid);
            $this->assertStringContainsString('operator="equal"', $unpaid);
            $this->assertStringContainsString('<f>SUM(J2:J', $unpaid);
            $this->assertStringContainsString('<pageSetup paperSize="9" orientation="landscape" fitToWidth="1" fitToHeight="0"', $unpaid);
        } finally {
            if (is_file($path)) {
                unlink($path);
            }
        }
    }

    /** @test */
    public function admin_can_download_excel_report_and_only_admin_can_export(): void
    {
        $this->invoice('2026-12-01', 1000000);

        $response = $this->actingAs($this->admin)->get(route('admin.laporan.export', ['type' => 'monthly', 'period' => '2026-12']));

        $response->assertOk()
            ->assertDownload('laporan-keuangan-monthly-2026-12.xlsx')
            ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $this->actingAs(User::factory()->tenant()->create())
            ->get(route('admin.laporan.export', ['type' => 'monthly', 'period' => '2026-12']))
            ->assertForbidden();

        auth()->logout();

        $this->get(route('admin.laporan.export', ['type' => 'monthly', 'period' => '2026-12']))
            ->assertRedirect(route('login'));
    }
}
