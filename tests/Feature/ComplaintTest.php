<?php

namespace Tests\Feature;

use App\Models\Building;
use App\Models\Complaint;
use App\Models\ComplaintEvent;
use App\Models\Resident;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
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
    public function tenant_can_attach_private_photo_and_only_owner_or_admin_can_view_it(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        $response = $this->actingAs($this->tenant)->post(route('tenant.keluhan.store'), [
            'title' => 'Pipa bocor',
            'description' => 'Ada kebocoran di bawah wastafel.',
            'photo' => UploadedFile::fake()->createWithContent('bukti.png', $png),
        ]);

        $response->assertRedirect(route('tenant.keluhan.index'));
        $complaint = Complaint::firstOrFail();
        $this->assertStringStartsWith('complaint-photos/', $complaint->photo_path);
        Storage::disk('local')->assertExists($complaint->photo_path);
        Storage::disk('public')->assertMissing($complaint->photo_path);

        $this->get(route('complaints.photo', $complaint))->assertOk();
        $this->actingAs($this->admin)->get(route('complaints.photo', $complaint))->assertOk();
        $otherTenant = User::factory()->tenant()->create();
        $this->actingAs($otherTenant)->get(route('complaints.photo', $complaint))->assertForbidden();
    }

    /** @test */
    public function complaint_form_allows_only_supported_photo_types_up_to_five_megabytes(): void
    {
        $this->actingAs($this->tenant);
        $base = ['title' => 'Kendala kamar', 'description' => 'Mohon diperiksa.'];

        $this->post(route('tenant.keluhan.store'), $base + [
            'photo' => UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'),
        ])->assertSessionHasErrors('photo');

        $this->post(route('tenant.keluhan.store'), $base + [
            'photo' => UploadedFile::fake()->create('terlalu-besar.jpg', 5121, 'image/jpeg'),
        ])->assertSessionHasErrors('photo');
    }

    /** @test */
    public function complaint_forms_and_detail_pages_show_photo_support(): void
    {
        Storage::fake('local');
        $complaint = Complaint::factory()->create([
            'room_id' => $this->room->id,
            'user_id' => $this->tenant->id,
            'photo_path' => 'complaint-photos/complaint.png',
        ]);
        Storage::disk('local')->put($complaint->photo_path, 'photo');

        $this->actingAs($this->tenant)->get(route('tenant.dashboard'))
            ->assertOk()
            ->assertSee('Ajukan keluhan + foto');
        $this->get(route('tenant.keluhan.create'))
            ->assertOk()
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertSee('name="photo"', false)
            ->assertSee('maksimal 5 MB');
        $this->get(route('tenant.keluhan.show', $complaint))
            ->assertOk()
            ->assertSee('Foto pendukung')
            ->assertSee(route('complaints.photo', $complaint), false);
        $this->actingAs($this->admin)->get(route('admin.keluhan.show', $complaint))
            ->assertOk()
            ->assertSee('complaint-detail-page', false)
            ->assertSee('Informasi keluhan')
            ->assertSee('Perbarui penanganan')
            ->assertSee('Foto pendukung')
            ->assertSee('Riwayat penanganan');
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
    public function tenant_complaint_list_has_a_helpful_empty_state_and_status_summary(): void
    {
        $this->actingAs($this->tenant)->get(route('tenant.keluhan.index'))->assertOk()
            ->assertSee('complaint-list-page', false)
            ->assertSee('complaint-kpis', false)
            ->assertSee('complaint-list-empty', false)
            ->assertSee('Belum ada keluhan')
            ->assertSee('Total keluhan')
            ->assertSee('Diajukan')
            ->assertSee('Diproses')
            ->assertSee('Selesai')
            ->assertSee('Ajukan keluhan');
    }

    /** @test */
    public function tenant_sees_only_own_complaints_and_cannot_view_others(): void
    {
        $own = Complaint::factory()->create(['room_id' => $this->room->id, 'user_id' => $this->tenant->id]);
        $other = Complaint::factory()->create(['room_id' => $this->room->id, 'user_id' => User::factory()->tenant()->create()->id]);

        $this->actingAs($this->tenant)->get(route('tenant.keluhan.index'))->assertOk()
            ->assertSee('complaint-list-page', false)
            ->assertSee('<details class="page-summary-disclosure">', false)
            ->assertSee('complaint-list-card', false)
            ->assertSee('Daftar keluhan')
            ->assertSee($own->title)
            ->assertDontSee($other->title);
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

        $this->actingAs($this->admin)->get(route('admin.keluhan.show', $complaint))
            ->assertOk()
            ->assertSee('name="estimated_days"', false)
            ->assertSee('wajib setiap perubahan');

        // Diajukan → Diproses
        $this->actingAs($this->admin)->put(route('admin.keluhan.update', $complaint), [
            'status' => 'processing',
            'handling_note' => 'Sedang dicek',
            'estimated_days' => 3,
        ])->assertRedirect(route('admin.keluhan.show', $complaint));
        $complaint->refresh();
        $this->assertSame(Complaint::STATUS_PROCESSING, $complaint->status);
        $this->assertSame('Sedang dicek', $complaint->handling_note);
        $this->assertSame($this->admin->id, $complaint->handled_by);
        $this->assertNotNull($complaint->handled_at);
        $this->assertSame(today()->addDays(3)->toDateString(), $complaint->estimated_resolution_date->toDateString());
        $this->actingAs($this->tenant)->get(route('tenant.keluhan.show', $complaint))
            ->assertOk()
            ->assertSee('Estimasi penyelesaian')
            ->assertSee($complaint->estimated_resolution_date->format('d/m/Y'));

        // Diproses → Selesai
        $this->actingAs($this->admin)->put(route('admin.keluhan.update', $complaint), [
            'status' => 'resolved',
            'handling_note' => 'Selesai diperbaiki',
        ])->assertRedirect(route('admin.keluhan.show', $complaint));
        $this->assertSame(Complaint::STATUS_RESOLVED, $complaint->fresh()->status);
        $this->actingAs($this->admin)->get(route('admin.keluhan.show', $complaint))
            ->assertOk()
            ->assertSee('Keluhan ini hanya dapat dilihat')
            ->assertDontSee(route('admin.keluhan.update', $complaint), false);

        // riwayat penanganan
        $this->assertGreaterThanOrEqual(2, ComplaintEvent::where('complaint_id', $complaint->id)->count());
        $this->assertDatabaseHas('complaint_events', ['complaint_id' => $complaint->id, 'status' => 'resolved']);
    }

    /** @test */
    public function admin_cannot_skip_or_reverse_status_transitions(): void
    {
        $complaint = Complaint::factory()->create(['room_id' => $this->room->id, 'user_id' => $this->tenant->id, 'status' => Complaint::STATUS_SUBMITTED]);

        // Diajukan → Selesai langsung ditolak (harus lewat Diproses)
        $this->actingAs($this->admin)->put(route('admin.keluhan.update', $complaint), [
            'status' => 'resolved',
            'handling_note' => 'Melewati tahap proses',
        ])->assertStatus(422);
        // sama→sama ditolak
        $this->actingAs($this->admin)->put(route('admin.keluhan.update', $complaint), [
            'status' => 'submitted',
            'handling_note' => 'Status tidak berubah',
        ])->assertStatus(422);
        $this->assertSame(Complaint::STATUS_SUBMITTED, $complaint->fresh()->status);

        $processing = Complaint::factory()->create([
            'room_id' => $this->room->id,
            'user_id' => $this->tenant->id,
            'status' => Complaint::STATUS_PROCESSING,
        ]);
        $this->actingAs($this->admin)->put(route('admin.keluhan.update', $processing), [
            'status' => 'submitted',
            'handling_note' => 'Tidak boleh mundur',
        ])->assertStatus(422);

        $resolved = Complaint::factory()->create([
            'room_id' => $this->room->id,
            'user_id' => $this->tenant->id,
            'status' => Complaint::STATUS_RESOLVED,
        ]);
        $this->actingAs($this->admin)->put(route('admin.keluhan.update', $resolved), [
            'status' => 'processing',
            'handling_note' => 'Tidak boleh dibuka kembali',
            'estimated_days' => 2,
        ])->assertStatus(422);
    }

    /** @test */
    public function admin_must_enter_a_note_for_each_change_and_an_estimate_when_starting_work(): void
    {
        $complaint = Complaint::factory()->create([
            'room_id' => $this->room->id,
            'user_id' => $this->tenant->id,
            'status' => Complaint::STATUS_SUBMITTED,
        ]);

        $this->actingAs($this->admin)
            ->put(route('admin.keluhan.update', $complaint), [
                'status' => 'processing',
                'estimated_days' => 3,
            ])
            ->assertSessionHasErrors('handling_note');
        $this->assertSame(Complaint::STATUS_SUBMITTED, $complaint->fresh()->status);

        $this->put(route('admin.keluhan.update', $complaint), [
            'status' => 'processing',
            'handling_note' => 'Mulai ditangani',
        ])->assertSessionHasErrors('estimated_days');

        $this->put(route('admin.keluhan.update', $complaint), [
            'status' => 'processing',
            'handling_note' => 'Mulai ditangani',
            'estimated_days' => 0,
        ])->assertSessionHasErrors('estimated_days');

        $this->put(route('admin.keluhan.update', $complaint), [
            'status' => 'processing',
            'handling_note' => 'Mulai ditangani',
            'estimated_days' => 4,
        ])->assertRedirect(route('admin.keluhan.show', $complaint));

        $this->put(route('admin.keluhan.update', $complaint), [
            'status' => 'resolved',
        ])->assertSessionHasErrors('handling_note');

        $this->assertSame(Complaint::STATUS_PROCESSING, $complaint->fresh()->status);
        $this->assertNotNull($complaint->fresh()->estimated_resolution_date);
    }

    /** @test */
    public function admin_status_validation(): void
    {
        $complaint = Complaint::factory()->create(['room_id' => $this->room->id, 'user_id' => $this->tenant->id]);

        $this->actingAs($this->admin)->put(route('admin.keluhan.update', $complaint), ['status' => 'hacked'])->assertSessionHasErrors('status');
        $this->actingAs($this->admin)->put(route('admin.keluhan.update', $complaint), ['status' => 'processing', 'handling_note' => str_repeat('x', 2001)])
            ->assertSessionHasErrors(['handling_note', 'estimated_days']);
    }
}
