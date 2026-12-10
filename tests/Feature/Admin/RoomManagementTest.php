<?php

namespace Tests\Feature\Admin;

use App\Models\Booking;
use App\Models\Building;
use App\Models\Resident;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class RoomManagementTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected Building $building;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create();
        $this->building = Building::factory()->create();
    }

    /** @test */
    public function guests_and_non_admins_cannot_manage_rooms(): void
    {
        $this->get(route('admin.kamar.index'))->assertRedirect(route('login'));

        $tenant = User::factory()->tenant()->create();
        $this->actingAs($tenant)->get(route('admin.kamar.index'))->assertForbidden();
        $this->actingAs($tenant)->post(route('admin.kamar.store'), [])->assertForbidden();
        $this->actingAs(User::factory()->prospective()->create())->get(route('admin.kamar.create'))->assertForbidden();
    }

    /** @test */
    public function admin_can_view_kamar_index(): void
    {
        $this->actingAs($this->admin)->get(route('admin.kamar.index'))->assertOk()->assertSee('Kelola Kamar');
    }

    /** @test */
    public function room_statuses_use_the_shared_tonal_badges_without_bootstrap_fills(): void
    {
        Room::factory()->create([
            'building_id' => $this->building->id,
            'number' => '101',
            'status' => Room::STATUS_AVAILABLE,
        ]);
        Room::factory()->create([
            'building_id' => $this->building->id,
            'number' => '102',
            'status' => Room::STATUS_OCCUPIED,
        ]);

        $html = $this->actingAs($this->admin)->get(route('admin.kamar.index'))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('admin-status-badge admin-status-success">Tersedia', $html);
        $this->assertStringContainsString('admin-status-badge admin-status-info">Terisi', $html);
        $this->assertStringNotContainsString('text-bg-success', $html);
        $this->assertStringNotContainsString('text-bg-info', $html);
    }

    /** @test */
    public function admin_can_view_modern_room_detail_with_responsive_layout(): void
    {
        $room = Room::factory()->create([
            'building_id' => $this->building->id,
            'number' => '101',
            'floor' => 1,
            'size' => '3x4',
            'monthly_rent' => 1200000,
            'status' => Room::STATUS_OCCUPIED,
            'description' => 'Kamar nyaman dengan pencahayaan alami.',
        ]);

        $this->actingAs($this->admin)->get(route('admin.kamar.show', $room))
            ->assertOk()
            ->assertSee('room-detail-page', false)
            ->assertSee('booking-detail-hero', false)
            ->assertSee('booking-detail-card', false)
            ->assertSee('room-detail-layout', false)
            ->assertSee('Ringkasan kamar')
            ->assertSee('Foto kamar belum tersedia')
            ->assertSee('Informasi kamar')
            ->assertSee('Gedung')
            ->assertSee($this->building->name)
            ->assertSee('Ukuran kamar')
            ->assertSee('3x4')
            ->assertSee('Rp 1.200.000')
            ->assertSee('Deskripsi kamar')
            ->assertSee('Kamar nyaman dengan pencahayaan alami.')
            ->assertSee(route('admin.kamar.edit', $room), false);
    }

    /** @test */
    public function admin_room_list_has_client_side_pagination_without_limiting_search_scope(): void
    {
        Room::factory()->count(12)->create(['building_id' => $this->building->id]);

        $html = $this->actingAs($this->admin)->get(route('admin.kamar.index'))
            ->assertOk()
            ->assertSee('data-dynamic-list-page-size="10"', false)
            ->assertSee('data-dynamic-list-pagination', false)
            ->assertSee('data-dynamic-list-search', false)
            ->assertSee('data-dynamic-list-status-filters', false)
            ->assertSee('data-dynamic-list-sort', false)
            ->assertSee('admin-mobile-cards', false)
            ->assertSee('admin-compact-actions', false)
            ->assertSee('data-bs-toggle="dropdown"', false)
            ->assertSee('data-label="Harga sewa/bulan"', false)
            ->getContent();

        $this->assertSame(12, substr_count($html, 'data-dynamic-item'));
        $this->assertSame(2, preg_match_all('/<tr data-dynamic-item hidden\\b/', $html));
    }

    /** @test */
    public function admin_can_render_create_room_form(): void
    {
        $this->actingAs($this->admin)->get(route('admin.kamar.create'))
            ->assertOk()
            ->assertSee('Tambah Kamar')
            ->assertSee('Tanggal tersedia')
            ->assertSee('type="file" name="photo"', false)
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertSee('room-form-card', false)
            ->assertSee('room-form-file', false)
            ->assertDontSee('template-foto-kamar')
            ->assertDontSee('Unduh template panduan foto kamar')
            ->assertSee('Selain ketiga itu, penghuni menyediakan barang keperluan sendiri.')
            ->assertDontSee('Ketentuan khusus')
            ->assertDontSee('name="terms"', false);

        $this->assertFileDoesNotExist(public_path('images/template-foto-kamar.svg'));
    }

    /** @test */
    public function admin_can_create_room_without_facility_picker_or_facility_sync(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.kamar.store'), [
            'building_id' => $this->building->id,
            'number' => 'A01',
            'floor' => 1,
            'size' => '3x4',
            'monthly_rent' => 1200000,
            'status' => Room::STATUS_AVAILABLE,
            'available_at' => '2026-12-15',
            'description' => 'Kamar nyaman',
            'photo' => null,
            'terms' => null,
            // field asing tidak disimpan (mass assignment); fasilitas tetap kamar mandi + WiFi:
            'facilities' => [9999], 'role' => 'admin', 'is_admin' => 1, 'id' => 999,
        ]);

        $response->assertRedirect(route('admin.kamar.index'));

        $room = Room::where('number', 'A01')->firstOrFail();
        $this->assertSame($this->building->id, $room->building_id);
        $this->assertSame('1200000.00', $room->monthly_rent);
        $this->assertFalse($room->facilities()->exists());
        $this->assertNotSame(999, $room->id);
    }

    /** @test */
    public function room_creation_shows_summary_popup_and_returns_to_origin_menu(): void
    {
        $payload = [
            'building_id' => $this->building->id,
            'number' => 'POP01',
            'floor' => 1,
            'size' => '3x4',
            'monthly_rent' => 1250000,
            'status' => Room::STATUS_AVAILABLE,
            'available_at' => '2026-12-15',
            'description' => 'Kamar siap huni',
        ];

        $this->actingAs($this->admin)
            ->post(route('admin.kamar.store'), $payload + ['return_to' => 'kamar'])
            ->assertRedirect(route('admin.kamar.index'));

        $room = Room::where('number', 'POP01')->firstOrFail();

        $this->actingAs($this->admin)->get(route('admin.kamar.index'))
            ->assertOk()
            ->assertSee('Kamar berhasil ditambahkan')
            ->assertSee('Gedung')
            ->assertSee($this->building->name)
            ->assertSee('Kamar')
            ->assertSee('POP01')
            ->assertSee('Tanggal')
            ->assertSee('15/12/2026')
            ->assertSee('Sewa Bulanan')
            ->assertSee('Rp 1.250.000')
            ->assertSee('Luas')
            ->assertSee('3x4')
            ->assertSee('Lihat detail')
            ->assertSee(route('admin.kamar.show', $room), false)
            ->assertSee('Kembali ke Kamar')
            ->assertSee(route('admin.kamar.index'), false)
            ->assertDontSee('alert alert-success', false);
    }

    /** @test */
    public function room_creation_popup_can_return_to_dashboard_when_opened_from_dashboard(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.kamar.create', ['return_to' => 'dashboard']))
            ->assertOk()
            ->assertSee('name="return_to" value="dashboard"', false);

        $this->actingAs($this->admin)
            ->post(route('admin.kamar.store'), [
                'building_id' => $this->building->id,
                'number' => 'POP02',
                'floor' => 2,
                'size' => '4x4',
                'monthly_rent' => 1500000,
                'status' => Room::STATUS_AVAILABLE,
                'return_to' => 'dashboard',
            ])
            ->assertRedirect(route('admin.dashboard'));

        $this->actingAs($this->admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Kamar berhasil ditambahkan')
            ->assertSee('POP02')
            ->assertSee('Kembali ke Dashboard')
            ->assertSee(route('admin.dashboard'), false);
    }

    /** @test */
    public function admin_can_upload_room_photo_and_special_terms_are_not_accepted(): void
    {
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');

        $response = $this->actingAs($this->admin)->post(route('admin.kamar.store'), [
            'building_id' => $this->building->id,
            'number' => 'FOTO01',
            'floor' => 1,
            'size' => '3x4',
            'monthly_rent' => 1200000,
            'status' => Room::STATUS_AVAILABLE,
            'photo' => UploadedFile::fake()->createWithContent('kamar.png', $png),
            'terms' => 'Ketentuan khusus yang tidak lagi dipakai',
        ]);

        $response->assertRedirect(route('admin.kamar.index'))->assertSessionHasNoErrors();

        $room = Room::where('number', 'FOTO01')->firstOrFail();
        $this->assertNotNull($room->photo);
        $this->assertStringStartsWith('/room-photos/', $room->photo);
        $this->assertSame('.png', substr($room->photo, -4));
        $this->assertNull($room->terms);

        $uploadedPath = public_path(substr($room->photo, 1));
        $this->assertFileExists($uploadedPath);
        File::delete($uploadedPath);
    }

    /** @test */
    public function room_photo_must_be_a_supported_image_within_size_limit(): void
    {
        $payload = [
            'building_id' => $this->building->id,
            'number' => 'FOTO02',
            'floor' => 1,
            'size' => '3x4',
            'monthly_rent' => 1200000,
            'status' => Room::STATUS_AVAILABLE,
        ];

        $this->actingAs($this->admin)
            ->post(route('admin.kamar.store'), $payload + [
                'photo' => UploadedFile::fake()->create('kamar.txt', 10, 'text/plain'),
            ])
            ->assertSessionHasErrors('photo');

        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');

        $this->actingAs($this->admin)
            ->post(route('admin.kamar.store'), $payload + [
                'photo' => UploadedFile::fake()->createWithContent('kamar.png', $png.str_repeat("\0", 6001 * 1024)),
            ])
            ->assertSessionHasErrors('photo');
    }

    /** @test */
    public function room_creation_validates_required_fields_and_values(): void
    {
        $this->actingAs($this->admin);

        // kosong
        $this->post(route('admin.kamar.store'), [])
            ->assertSessionHasErrors(['building_id', 'number', 'floor', 'size', 'monthly_rent', 'status']);

        $base = ['building_id' => $this->building->id, 'number' => 'X', 'floor' => 1, 'size' => '3x4',
            'monthly_rent' => 1000000, 'status' => 'available'];

        // building tidak ada
        $this->post(route('admin.kamar.store'), array_merge($base, ['building_id' => 9999]))->assertSessionHasErrors('building_id');
        // monthly_rent bukan angka / negatif
        $this->post(route('admin.kamar.store'), array_merge($base, ['monthly_rent' => 'abc']))->assertSessionHasErrors('monthly_rent');
        $this->post(route('admin.kamar.store'), array_merge($base, ['monthly_rent' => -5]))->assertSessionHasErrors('monthly_rent');
        // status tidak valid
        $this->post(route('admin.kamar.store'), array_merge($base, ['status' => 'hacked']))->assertSessionHasErrors('status');
    }

    /** @test */
    public function room_number_must_be_unique_per_building(): void
    {
        Room::factory()->create(['building_id' => $this->building->id, 'number' => 'A01']);

        $payload = ['building_id' => $this->building->id, 'number' => 'A01', 'floor' => 1, 'size' => '3x4',
            'monthly_rent' => 1000000, 'status' => 'available'];

        $this->actingAs($this->admin)->post(route('admin.kamar.store'), $payload)->assertSessionHasErrors('number');

        // nomor sama di gedung LAIN boleh
        $other = Building::factory()->create();
        $this->actingAs($this->admin)->post(route('admin.kamar.store'), array_merge($payload, ['building_id' => $other->id]))
            ->assertSessionHasNoErrors();
    }

    /** @test */
    public function admin_can_update_room_and_keep_unique_number(): void
    {
        $room = Room::factory()->create([
            'building_id' => $this->building->id,
            'number' => 'A01',
            'monthly_rent' => 1000000,
            'photo' => '/room-photos/lama.png',
        ]);

        $response = $this->actingAs($this->admin)->put(route('admin.kamar.update', $room), [
            'building_id' => $this->building->id, 'number' => 'A01', 'floor' => 2, 'size' => '4x4',
            'monthly_rent' => 1500000, 'status' => Room::STATUS_MAINTENANCE,
        ]);

        $response->assertRedirect(route('admin.kamar.index'));
        $room->refresh();
        $this->assertSame(2, $room->floor);
        $this->assertSame('1500000.00', $room->monthly_rent);
        $this->assertSame(Room::STATUS_MAINTENANCE, $room->status);
        $this->assertSame('/room-photos/lama.png', $room->photo);
    }

    /** @test */
    public function admin_can_replace_room_photo_on_update(): void
    {
        $room = Room::factory()->create([
            'building_id' => $this->building->id,
            'number' => 'FOTO03',
            'photo' => '/room-photos/lama.png',
        ]);

        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');

        $this->actingAs($this->admin)->put(route('admin.kamar.update', $room), [
            'building_id' => $room->building_id,
            'number' => $room->number,
            'floor' => $room->floor,
            'size' => $room->size,
            'monthly_rent' => $room->monthly_rent,
            'status' => $room->status,
            'photo' => UploadedFile::fake()->createWithContent('baru.png', $png),
        ])->assertRedirect(route('admin.kamar.index'))->assertSessionHasNoErrors();

        $room->refresh();
        $this->assertNotSame('/room-photos/lama.png', $room->photo);
        $this->assertStringStartsWith('/room-photos/', $room->photo);

        $uploadedPath = public_path(substr($room->photo, 1));
        $this->assertFileExists($uploadedPath);
        File::delete($uploadedPath);
    }

    /** @test */
    public function admin_can_delete_available_empty_room(): void
    {
        $room = Room::factory()->create(['building_id' => $this->building->id, 'status' => Room::STATUS_AVAILABLE]);

        $this->actingAs($this->admin)->delete(route('admin.kamar.destroy', $room))->assertRedirect(route('admin.kamar.index'));
        $this->assertDatabaseMissing('rooms', ['id' => $room->id]);
    }

    /** @test */
    public function cannot_delete_room_that_is_occupied_or_booked(): void
    {
        $occupied = Room::factory()->create(['building_id' => $this->building->id, 'status' => Room::STATUS_OCCUPIED]);
        $booked = Room::factory()->create(['building_id' => $this->building->id, 'status' => Room::STATUS_BOOKED]);

        $this->actingAs($this->admin)->delete(route('admin.kamar.destroy', $occupied))->assertForbidden();
        $this->actingAs($this->admin)->delete(route('admin.kamar.destroy', $booked))->assertForbidden();

        $this->assertDatabaseHas('rooms', ['id' => $occupied->id]);
        $this->assertDatabaseHas('rooms', ['id' => $booked->id]);
    }

    /** @test */
    public function cannot_delete_room_with_active_resident(): void
    {
        $room = Room::factory()->create(['building_id' => $this->building->id, 'status' => Room::STATUS_AVAILABLE]);
        Resident::factory()->create(['room_id' => $room->id, 'status' => Resident::STATUS_ACTIVE]);

        $this->actingAs($this->admin)->delete(route('admin.kamar.destroy', $room))->assertForbidden();
        $this->assertDatabaseHas('rooms', ['id' => $room->id]);
    }

    /** @test */
    public function cannot_delete_room_with_pending_or_approved_booking(): void
    {
        foreach ([Booking::STATUS_PENDING, Booking::STATUS_APPROVED] as $status) {
            $room = Room::factory()->create(['building_id' => $this->building->id, 'status' => Room::STATUS_AVAILABLE]);
            Booking::factory()->create(['room_id' => $room->id, 'status' => $status]);

            $this->actingAs($this->admin)->delete(route('admin.kamar.destroy', $room))->assertForbidden();
            $this->assertDatabaseHas('rooms', ['id' => $room->id]);
        }
    }

    /** @test */
    public function non_admin_cannot_delete_room(): void
    {
        $room = Room::factory()->create(['building_id' => $this->building->id, 'status' => Room::STATUS_AVAILABLE]);

        $this->actingAs(User::factory()->tenant()->create())->delete(route('admin.kamar.destroy', $room))->assertForbidden();
        $this->assertDatabaseHas('rooms', ['id' => $room->id]);
    }
}
