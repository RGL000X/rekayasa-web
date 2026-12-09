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
            $this->assertStringContainsString('admin-data-table', $html, $page);
            $this->assertStringContainsString('admin-data-table-wrap', $html, $page);
            $this->assertStringContainsString('<table', $html, $page);
            $this->assertStringNotContainsString('table-responsive', $html, $page);
            $this->assertStringContainsString('admin-table-actions', $html, $page);
            $this->assertStringNotContainsString('bi-three-dots-vertical', $html, $page);
            $this->assertStringNotContainsString('admin-action-menu', $html, $page);
        }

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
    }
}
