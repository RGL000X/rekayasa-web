<?php

namespace Tests\Feature;

use App\Models\Building;
use App\Models\Complaint;
use App\Models\ComplaintEvent;
use App\Models\Resident;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ComplaintTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $tenant;

    protected Room $room;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
        $this->tenant = User::factory()->tenant()->create();
        $this->room = Room::factory()->create(['building_id' => Building::factory()->create()->id, 'status' => Room::STATUS_OCCUPIED]);
        Resident::factory()->create(['room_id' => $this->room->id, 'user_id' => $this->tenant->id, 'status' => Resident::STATUS_ACTIVE]);
    }

    /** @test */
    public function guests_and_non_tenant_cannot_submit(): void
    {
        $this->get(route('tenant.keluhan.create'))->assertRedirect(route('login'));
        $this->post(route('tenant.keluhan.store'), ['title' => 'X', 'description' => 'Y'])->assertRedirect(route('login'));
        $this->actingAs(User::factory()->prospective()->create())->post(route('tenant.keluhan.store'), ['title' => 'X', 'description' => 'Y'])->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->get(route('tenant.keluhan.index'))->assertForbidden();
    }

    /** @test */
    public function tenant_can_submit_complaint_kamar_otomatis_and_records_event(): void
    {
        $response = $this->actingAs($this->tenant)->post(route('tenant.keluhan.store'), [
            'title' => 'AC rusak', 'description' => 'AC tidak dingin sejak kemarin.',
            // kamar tidak dari input; field asing diabaikan
            'room_id' => 999, 'user_id' => 999, 'status' => 'resolved', 'handling_note' => 'x',
        ]);

        $response->assertRedirect(route('tenant.keluhan.index'));

        $complaint = Complaint::firstOrFail();
        $this->assertSame($this->tenant->id, $complaint->user_id);
        $this->assertSame($this->room->id, $complaint->room_id);            // kamar otomatis kamar penghuni, bukan 999
        $this->assertSame(Complaint::STATUS_SUBMITTED, $complaint->status); // diajukan
        $this->assertNull($complaint->handling_note);
        $this->assertDatabaseHas('complaint_events', ['complaint_id' => $complaint->id, 'status' => 'submitted']);
    }

    /** @test */
    public function complaint_validation(): void
    {
        $this->actingAs($this->tenant);
        $this->post(route('tenant.keluhan.store'), [])->assertSessionHasErrors(['title', 'description']);
    }

    /** @test */
    public function cannot_submit_for_room_not_owned(): void
    {
        // kamar dari penghuni lain tidak bisa dipakai; kamar otomatis milik sendiri
        $otherRoom = Room::factory()->create(['building_id' => $this->room->building_id]);
        $this->actingAs($this->tenant)->post(route('tenant.keluhan.store'), ['title' => 'X', 'description' => 'Y', 'room_id' => $otherRoom->id]);
        $this->assertSame($this->room->id, Complaint::firstOrFail()->room_id);
    }

    /** @test */
    public function cannot_submit_without_active_room(): void
    {
        $tenant = User::factory()->tenant()->create(); // tanpa resident aktif
        $this->actingAs($tenant)->post(route('tenant.keluhan.store'), ['title' => 'X', 'description' => 'Y'])->assertStatus(422);
    }

    /** @test */
    public function tenant_sees_only_own_complaints_and_cannot_view_others(): void
    {
        $own = Complaint::factory()->create(['room_id' => $this->room->id, 'user_id' => $this->tenant->id]);
        $other = Complaint::factory()->create(['room_id' => $this->room->id, 'user_id' => User::factory()->tenant()->create()->id]);

        $this->actingAs($this->tenant)->get(route('tenant.keluhan.index'))->assertOk()->assertSee($own->title)->assertDontSee($other->title);
        $this->actingAs($this->tenant)->get(route('tenant.keluhan.show', $other))->assertForbidden();
        // admin bisa lihat
        $this->actingAs($this->admin)->get(route('tenant.keluhan.show', $other))->assertForbidden(); // tenant-only route
    }

    // ---- Admin G.1 ----

    /** @test */
    public function guests_and_non_admins_cannot_manage(): void
    {
        $complaint = Complaint::factory()->create(['room_id' => $this->room->id, 'user_id' => $this->tenant->id]);

        $this->get(route('admin.keluhan.index'))->assertRedirect(route('login'));
        $this->actingAs($this->tenant)->get(route('admin.keluhan.index'))->assertForbidden();
        $this->actingAs($this->tenant)->put(route('admin.keluhan.update', $complaint), ['status' => 'processing'])->assertForbidden();
    }

    /** @test */
    public function admin_can_view_and_update_status_with_handling_note_and_event(): void
    {
        $complaint = Complaint::factory()->create(['room_id' => $this->room->id, 'user_id' => $this->tenant->id, 'status' => Complaint::STATUS_SUBMITTED]);

        $this->actingAs($this->admin)->get(route('admin.keluhan.show', $complaint))->assertOk();

        // Diajukan → Diproses
        $this->actingAs($this->admin)->put(route('admin.keluhan.update', $complaint), ['status' => 'processing', 'handling_note' => 'Sedang dicek'])
            ->assertRedirect(route('admin.keluhan.index'));
        $complaint->refresh();
        $this->assertSame(Complaint::STATUS_PROCESSING, $complaint->status);
        $this->assertSame('Sedang dicek', $complaint->handling_note);
        $this->assertSame($this->admin->id, $complaint->handled_by);
        $this->assertNotNull($complaint->handled_at);

        // Diproses → Selesai
        $this->actingAs($this->admin)->put(route('admin.keluhan.update', $complaint), ['status' => 'resolved', 'handling_note' => 'Selesai diperbaiki']);
        $this->assertSame(Complaint::STATUS_RESOLVED, $complaint->fresh()->status);

        // riwayat penanganan
        $this->assertGreaterThanOrEqual(2, ComplaintEvent::where('complaint_id', $complaint->id)->count());
        $this->assertDatabaseHas('complaint_events', ['complaint_id' => $complaint->id, 'status' => 'resolved']);
    }

    /** @test */
    public function admin_cannot_skip_or_reverse_status_transitions(): void
    {
        $complaint = Complaint::factory()->create(['room_id' => $this->room->id, 'user_id' => $this->tenant->id, 'status' => Complaint::STATUS_SUBMITTED]);

        // Diajukan → Selesai langsung ditolak (harus lewat Diproses)
        $this->actingAs($this->admin)->put(route('admin.keluhan.update', $complaint), ['status' => 'resolved'])->assertStatus(422);
        // sama→sama ditolak
        $this->actingAs($this->admin)->put(route('admin.keluhan.update', $complaint), ['status' => 'submitted'])->assertStatus(422);
        $this->assertSame(Complaint::STATUS_SUBMITTED, $complaint->fresh()->status);
    }

    /** @test */
    public function admin_status_validation(): void
    {
        $complaint = Complaint::factory()->create(['room_id' => $this->room->id, 'user_id' => $this->tenant->id]);

        $this->actingAs($this->admin)->put(route('admin.keluhan.update', $complaint), ['status' => 'hacked'])->assertSessionHasErrors('status');
        $this->actingAs($this->admin)->put(route('admin.keluhan.update', $complaint), ['status' => 'processing', 'handling_note' => str_repeat('x', 2001)])
            ->assertSessionHasErrors('handling_note');
    }
}
