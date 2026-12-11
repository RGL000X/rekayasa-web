<?php

namespace Tests\Feature\Admin;

use App\Models\Booking;
use App\Models\Building;
use App\Models\Complaint;
use App\Models\Resident;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminListsLayoutTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function admin_sections_use_dynamic_responsive_tables_without_removing_actions(): void
    {
        $admin = User::factory()->admin()->create();
        $tenant = User::factory()->tenant()->create();
        User::factory()->prospective()->create();
        $room = Room::factory()->create(['building_id' => Building::factory()->create()->id]);
        $resident = Resident::factory()->create(['room_id' => $room->id, 'user_id' => $tenant->id]);
        $booking = Booking::factory()->create(['room_id' => $room->id, 'user_id' => $tenant->id]);
        $complaint = Complaint::factory()->create(['room_id' => $room->id, 'user_id' => $tenant->id]);

        $listPages = [
            route('admin.kamar.index'),
            route('admin.penghuni.index'),
            route('admin.bookings.index'),
            route('admin.keluhan.index'),
        ];

        foreach ($listPages as $page) {
            $html = $this->actingAs($admin)->get($page)->assertOk()->getContent();

            $this->assertStringContainsString('data-dynamic-list', $html, $page);
            $this->assertStringContainsString('data-dynamic-list-search', $html, $page);
            $this->assertStringContainsString('data-dynamic-list-status-filters', $html, $page);
            $this->assertStringContainsString('data-dynamic-list-sort', $html, $page);
            $this->assertStringContainsString('data-dynamic-list-pagination', $html, $page);
            $this->assertStringContainsString('admin-data-table', $html, $page);
            $this->assertStringContainsString('admin-data-table-wrap', $html, $page);
            $this->assertStringContainsString('page-summary-disclosure', $html, $page);
            $this->assertStringContainsString('<table', $html, $page);
            $this->assertStringNotContainsString('table-responsive', $html, $page);
            $this->assertTrue(
                str_contains($html, 'admin-table-actions') || str_contains($html, 'admin-compact-actions'),
                $page,
            );
            $this->assertStringNotContainsString('bi-three-dots-vertical', $html, $page);
        }

        $residentHtml = $this->actingAs($admin)->get(route('admin.penghuni.index'))->assertOk()->getContent();
        $this->assertSame(2, substr_count($residentHtml, 'data-dynamic-list-pagination'));

        $detailPages = [
            route('admin.kamar.show', $room),
            route('admin.penghuni.show', $resident),
            route('admin.penghuni.verify', $tenant),
            route('admin.bookings.show', $booking),
            route('admin.keluhan.show', $complaint),
        ];

        foreach ($detailPages as $page) {
            $html = $this->actingAs($admin)->get($page)->assertOk()->getContent();
            $this->assertStringNotContainsString('<table', $html, $page);
        }

        $complaintHtml = $this->actingAs($admin)->get(route('admin.keluhan.index'))->assertOk()->getContent();
        $this->assertStringContainsString('<details class="dynamic-toolbar-advanced">', $complaintHtml);
        foreach ([
            'admin-management-hero',
            'admin-summary-card',
            'admin-mobile-cards',
            'data-label="Keluhan"',
            'data-label="Penanganan terakhir"',
            'admin-complaint-action-wrap',
        ] as $element) {
            $this->assertStringContainsString($element, $complaintHtml, $element);
        }

        foreach ([
            'dynamic-toolbar-grid',
            'dynamic-toolbar-search',
            'dynamic-toolbar-filters',
            'dynamic-toolbar-sort',
            'dynamic-toolbar-footer',
            'dynamic-toolbar-result',
            'dynamic-toolbar-reset',
        ] as $element) {
            $this->assertStringContainsString($element, $complaintHtml, $element);
        }
    }

    /** @test */
    public function resident_lists_use_labelled_mobile_cards_and_a_compact_offcanvas_menu(): void
    {
        $admin = User::factory()->admin()->create();
        $tenant = User::factory()->tenant()->create(['name' => 'Penghuni Tampilan Mobile']);
        $room = Room::factory()->create(['building_id' => Building::factory()->create()->id]);
        Resident::factory()->create(['room_id' => $room->id, 'user_id' => $tenant->id]);

        $html = $this->actingAs($admin)->get(route('admin.penghuni.index'))->assertOk()->getContent();

        foreach ([
            'admin-mobile-cards',
            'data-label="Nama penghuni"',
            'data-label="Kamar"',
            'data-label="No. HP"',
            'data-label="Tanggal masuk"',
            'data-label="Status"',
            'data-label="Aksi"',
            'kost-mobile-menu',
            'Buka menu admin',
            'aria-current="page"',
        ] as $element) {
            $this->assertStringContainsString($element, $html, $element);
        }

        $appCss = file_get_contents(resource_path('css/app.css')) ?: '';
        $adminCss = file_get_contents(resource_path('css/admin-tables.css')) ?: '';
        $css = file_get_contents(resource_path('css/admin-tables.css')) ?: '';
        $this->assertStringContainsString('@media (max-width: 767.98px)', $css);
        $this->assertStringContainsString('content: attr(data-label)', $css);
        $this->assertStringContainsString('.admin-mobile-cards .admin-data-table tbody tr[hidden] { display: none; }', $css);
        $this->assertStringContainsString('--bs-offcanvas-width: min(17.5rem, 88vw)', $appCss);
        $this->assertStringContainsString('flex: 0 0 17.5rem', $appCss);
        $this->assertStringContainsString('.offcanvas-backdrop.show { opacity: 0.78; }', $appCss);
        $this->assertStringContainsString('padding: 0.5rem 1rem 1.25rem', $appCss);
        $this->assertStringNotContainsString('top: 1rem;', $adminCss);
    }
}
