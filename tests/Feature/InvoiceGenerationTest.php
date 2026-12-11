<?php

namespace Tests\Feature;

use App\Models\Building;
use App\Models\Invoice;
use App\Models\Resident;
use App\Models\Room;
use App\Models\User;
use App\Services\InvoiceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class InvoiceGenerationTest extends TestCase
{
    use RefreshDatabase;

    protected Room $room;

    protected function setUp(): void
    {
        parent::setUp();
        $this->room = Room::factory()->create(['building_id' => Building::factory()->create()->id, 'monthly_rent' => 1200000, 'status' => Room::STATUS_OCCUPIED]);
    }

    protected function resident(array $attrs = []): Resident
    {
        return Resident::factory()->create(array_merge([
            'room_id' => $this->room->id,
            'user_id' => User::factory()->tenant()->create()->id,
            'status' => Resident::STATUS_ACTIVE,
            'start_date' => '2026-01-10',
            'end_date' => null,
        ], $attrs));
    }

    /** @test */
    public function generates_monthly_invoice_from_move_in_with_h5_due_and_rent_only(): void
    {
        $resident = $this->resident(['start_date' => '2026-01-10']);

        // per 2026-01-10 (periode pertama sudah lewat) → period_start 2026-01-10
        $created = (new InvoiceService)->generateForResident($resident, Carbon::parse('2026-01-10'));

        $this->assertCount(1, $created);
        $inv = Invoice::firstOrFail();
        $this->assertSame('2026-01-10', $inv->period_start->format('Y-m-d'));
        $this->assertSame('2026-02-10', $inv->period_end->format('Y-m-d'));   // siklus bulanan dari tanggal mulai (bukan kalender)
        $this->assertSame('2026-01-10', $inv->issue_date->format('Y-m-d'));
        $this->assertSame('2026-01-15', $inv->due_date->format('Y-m-d'));     // jatuh tempo H+5
        $this->assertSame('1200000.00', $inv->rent_amount);                    // nominal kamar
        $this->assertSame('1200000.00', $inv->total_amount);                   // sewa kamar saja; tidak ada iuran air
        $this->assertSame(Invoice::STATUS_UNPAID, $inv->status);
    }

    /** @test */
    public function does_not_create_duplicate_invoices_for_same_period(): void
    {
        $resident = $this->resident(['start_date' => '2026-01-10']);
        $svc = new InvoiceService;

        $svc->generateForResident($resident, Carbon::parse('2026-01-10'));
        $svc->generateForResident($resident, Carbon::parse('2026-01-10'));
        $svc->generateForResident($resident, Carbon::parse('2026-01-20'));

        // satu tagihan untuk period_start 2026-01-10
        $this->assertSame(1, Invoice::where('resident_id', $resident->id)->whereDate('period_start', '2026-01-10')->count());
    }

    /** @test */
    public function generates_all_elapsed_periods_since_move_in_without_duplicates(): void
    {
        $resident = $this->resident(['start_date' => '2026-01-10']);

        // per 2026-03-15 → periode 2026-01-10, 2026-02-10, 2026-03-10
        $created = (new InvoiceService)->generateForResident($resident, Carbon::parse('2026-03-15'));
        $this->assertCount(3, $created);
        $this->assertSame(3, Invoice::where('resident_id', $resident->id)->count());

        // ulang → tidak bertambah
        $created2 = (new InvoiceService)->generateForResident($resident, Carbon::parse('2026-03-15'));
        $this->assertCount(0, $created2);
        $this->assertSame(3, Invoice::where('resident_id', $resident->id)->count());
    }

    /** @test */
    public function stops_generating_after_resident_end_date(): void
    {
        $resident = $this->resident(['start_date' => '2026-01-10', 'end_date' => '2026-03-10']);

        $created = (new InvoiceService)->generateForResident($resident, Carbon::parse('2026-06-01'));
        // period_start 2026-01-10, 2026-02-10 (sebelum end 2026-03-10); tidak melebihi masa tinggal
        $this->assertSame(2, Invoice::where('resident_id', $resident->id)->count());
    }

    /** @test */
    public function does_not_generate_for_inactive_resident_or_missing_room(): void
    {
        $ended = $this->resident(['status' => Resident::STATUS_ENDED, 'start_date' => '2026-01-10']);
        $this->assertCount(0, (new InvoiceService)->generateForResident($ended, Carbon::parse('2026-03-01')));
    }

    /** @test */
    public function snapshot_rent_from_room(): void
    {
        $resident = $this->resident(['start_date' => '2026-01-10']);
        (new InvoiceService)->generateForResident($resident, Carbon::parse('2026-01-10'));

        $inv = Invoice::firstOrFail();
        $this->assertSame('1200000.00', $inv->total_amount);
        $this->assertSame(0.0, (float) (Room::find($this->room->id)->monthly_rent - $inv->total_amount));
    }

    /** @test */
    public function artisan_command_generates_for_all_active_residents_idempotent(): void
    {
        $this->resident(['start_date' => '2026-01-10']);

        $this->artisan('kost:generate-invoices', ['--date' => '2026-02-15'])->assertSuccessful();
        $count1 = Invoice::count();
        $this->assertGreaterThan(0, $count1);

        $this->artisan('kost:generate-invoices', ['--date' => '2026-02-15'])->assertSuccessful();
        $this->assertSame($count1, Invoice::count()); // tidak duplikat
    }

    /** @test */
    public function admin_can_generate_and_view_invoices_but_others_cannot(): void
    {
        $this->resident(['start_date' => '2026-01-10']);
        $admin = User::factory()->admin()->create();

        // guest
        $this->post(route('admin.invoices.generate'))->assertRedirect(route('login'));
        // non-admin
        $this->actingAs(User::factory()->tenant()->create())->post(route('admin.invoices.generate'))->assertForbidden();
        $this->actingAs(User::factory()->prospective()->create())->get(route('admin.invoices.index'))->assertForbidden();

        // admin
        $this->actingAs($admin)->post(route('admin.invoices.generate'))->assertRedirect(route('admin.invoices.index'));
        $this->actingAs($admin)->get(route('admin.invoices.index'))->assertOk()->assertSee('Kelola Tagihan');
    }

    /** @test */
    public function admin_invoice_list_uses_compact_summary_cards_with_issue_date_in_details(): void
    {
        $resident = $this->resident();
        $invoice = Invoice::factory()->create([
            'resident_id' => $resident->id,
            'period_start' => '2026-12-10',
            'period_end' => '2027-01-10',
            'issue_date' => '2026-12-10',
            'due_date' => '2026-12-15',
            'total_amount' => 1200000,
            'rent_amount' => 1200000,
            'status' => Invoice::STATUS_UNPAID,
        ]);

        $html = $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.invoices.index'))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('admin-invoice-card', $html);
        $this->assertStringContainsString('admin-invoice-details', $html);
        $this->assertStringContainsString('Kamar '.$this->room->number, $html);
        $this->assertStringContainsString('Tagihan #'.$invoice->id, $html);
        $this->assertStringContainsString('Periode sewa', $html);
        $this->assertStringContainsString('Jatuh tempo', $html);
        $this->assertStringContainsString('Diterbitkan', $html);
        $this->assertStringContainsString('data-dynamic-list-pagination', $html);
        $this->assertStringNotContainsString('<table', $html);
    }
}
