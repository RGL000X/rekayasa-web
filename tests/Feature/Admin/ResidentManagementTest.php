<?php

namespace Tests\Feature\Admin;

use App\Models\Booking;
use App\Models\Building;
use App\Models\Resident;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ResidentManagementTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected Room $room;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create();
        $this->room = Room::factory()->create(['building_id' => Building::factory()->create()->id, 'status' => Room::STATUS_AVAILABLE]);
    }

    /** @test */
    public function approving_booking_creates_resident_links_room_and_sets_tenant(): void
    {
        $start = Carbon::parse('2026-12-10');
        $user = User::factory()->prospective()->create();
        $booking = Booking::factory()->create(['room_id' => $this->room->id, 'user_id' => $user->id, 'status' => Booking::STATUS_PENDING,
            'start_date' => $start->format('Y-m-d'), 'end_date' => $start->copy()->addMonthNoOverflow()->format('Y-m-d')]);

        $this->actingAs($this->admin)->post(route('admin.bookings.approve', $booking))->assertRedirect();

        // penghuni-kamar konsisten
        $this->assertDatabaseHas('residents', [
            'user_id' => $user->id, 'room_id' => $this->room->id, 'status' => Resident::STATUS_ACTIVE,
        ]);
        $this->assertSame(
            $start->format('Y-m-d'),
            Resident::where('user_id', $user->id)->where('room_id', $this->room->id)->firstOrFail()->start_date->format('Y-m-d'),
        );
        $this->assertSame(User::ROLE_TENANT, $user->fresh()->role);            // calon penghuni → penghuni
        $this->assertSame(Room::STATUS_OCCUPIED, $this->room->fresh()->status); // kamar terisi
    }

    /** @test */
    public function guests_and_non_admins_cannot_manage_residents(): void
    {
        $this->get(route('admin.penghuni.index'))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->tenant()->create())->get(route('admin.penghuni.index'))->assertForbidden();
        $this->actingAs(User::factory()->prospective()->create())->get(route('admin.penghuni.create'))->assertForbidden();
    }

    /** @test */
    public function admin_can_view_residents(): void
    {
        Resident::factory()->create(['room_id' => $this->room->id]);
        $this->actingAs($this->admin)->get(route('admin.penghuni.index'))->assertOk()->assertSee('Kelola Penghuni');
    }

    /** @test */
    public function registered_prospective_users_are_listed_with_verification_instead_of_add(): void
    {
        $user = User::factory()->prospective()->create([
            'name' => 'Calon Penghuni Terdaftar',
            'email' => 'calon-terdaftar@example.com',
            'whatsapp' => '081234567890',
            'origin_address' => 'Jalan KTP Nomor 1',
            'id_card_path' => 'id-cards/ktp.png',
        ]);
        User::factory()->tenant()->create(['name' => 'Penghuni Lain']);

        $response = $this->actingAs($this->admin)->get(route('admin.penghuni.index'))->assertOk();

        $response->assertSee('Calon penghuni terdaftar')
            ->assertSee($user->name)
            ->assertSee($user->email)
            ->assertSee($user->whatsapp)
            ->assertSee($user->origin_address)
            ->assertSee('KTP terunggah')
            ->assertSee('Verifikasi')
            ->assertSee(route('admin.penghuni.verify', $user), false)
            ->assertDontSee('Tambah Penghuni')
            ->assertDontSee('Penghuni Lain');
    }

    /** @test */
    public function admin_can_verify_registration_data_and_private_ktp(): void
    {
        Storage::fake('local');

        $user = User::factory()->prospective()->create([
            'name' => 'Calon Verifikasi KTP',
            'email' => 'verifikasi-ktp@example.com',
            'whatsapp' => '081298765432',
            'origin_address' => 'Jalan Identitas Nomor 9',
            'id_card_path' => 'id-cards/ktp.png',
        ]);

        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        Storage::disk('local')->put($user->id_card_path, $png);

        $response = $this->actingAs($this->admin)->get(route('admin.penghuni.verify', $user))->assertOk();

        $response->assertSee('Verifikasi data & KTP')
            ->assertSee($user->name)
            ->assertSee($user->email)
            ->assertSee($user->whatsapp)
            ->assertSee($user->origin_address)
            ->assertSee('Foto / dokumen KTP')
            ->assertSee('Foto KTP '.$user->name, false)
            ->assertSee(route('user.id-card', $user), false)
            ->assertSee(route('user.id-card', $user).'"', false);

        $this->get(route('user.id-card', $user))->assertOk();
    }

    /** @test */
    public function verification_reports_missing_ktp_and_requires_admin(): void
    {
        Storage::fake('local');
        $user = User::factory()->prospective()->create(['id_card_path' => 'id-cards/missing.png']);

        $this->actingAs($this->admin)->get(route('admin.penghuni.verify', $user))
            ->assertOk()
            ->assertSee('KTP tidak ditemukan atau belum diunggah')
            ->assertSee('Verifikasi keberadaan dan kebenaran KTP belum dapat dilakukan');

        $this->actingAs(User::factory()->tenant()->create())->get(route('admin.penghuni.verify', $user))->assertForbidden();
    }

    /** @test */
    public function admin_can_add_resident_manually_with_validation_and_consistency(): void
    {
        $tenant = User::factory()->prospective()->create();

        $response = $this->actingAs($this->admin)->post(route('admin.penghuni.store'), [
            'user_id' => $tenant->id, 'room_id' => $this->room->id, 'start_date' => '2026-12-01', 'end_date' => '2027-01-01',
        ]);

        $response->assertRedirect(route('admin.penghuni.index'));
        $this->assertDatabaseHas('residents', ['user_id' => $tenant->id, 'room_id' => $this->room->id, 'status' => 'active']);
        $this->assertSame(User::ROLE_TENANT, $tenant->fresh()->role);
        $this->assertSame(Room::STATUS_OCCUPIED, $this->room->fresh()->status);
    }

    /** @test */
    public function manual_add_validation(): void
    {
        $this->actingAs($this->admin);

        $this->post(route('admin.penghuni.store'), [])->assertSessionHasErrors(['user_id', 'room_id', 'start_date']);
        $this->post(route('admin.penghuni.store'), ['user_id' => 9999, 'room_id' => $this->room->id, 'start_date' => '2026-12-01'])
            ->assertSessionHasErrors('user_id');
        $this->post(route('admin.penghuni.store'), ['user_id' => $this->admin->id, 'room_id' => 9999, 'start_date' => '2026-12-01'])
            ->assertSessionHasErrors('room_id');
    }

    /** @test */
    public function manual_add_rejects_conflicting_room(): void
    {
        $room = Room::factory()->create(['building_id' => $this->room->building_id, 'status' => Room::STATUS_OCCUPIED]);
        Resident::factory()->create(['room_id' => $room->id, 'status' => Resident::STATUS_ACTIVE,
            'start_date' => '2026-01-01', 'end_date' => null]);

        $this->actingAs($this->admin)->post(route('admin.penghuni.store'), [
            'user_id' => User::factory()->create()->id, 'room_id' => $room->id, 'start_date' => '2026-12-01',
        ])->assertSessionHasErrors('start_date');
    }

    /** @test */
    public function ending_residency_sets_ended_frees_room_reverts_role_and_keeps_history(): void
    {
        $tenant = User::factory()->tenant()->create();
        $resident = Resident::factory()->create(['room_id' => $this->room->id, 'user_id' => $tenant->id, 'status' => Resident::STATUS_ACTIVE]);
        $this->room->update(['status' => Room::STATUS_OCCUPIED]);

        $this->actingAs($this->admin)->post(route('admin.penghuni.end', $resident), ['exit_note' => 'Pindah', 'end_date' => '2026-12-31'])
            ->assertRedirect(route('admin.penghuni.index'));

        $resident->refresh();
        $this->assertSame(Resident::STATUS_ENDED, $resident->status);         // tidak dihapus
        $this->assertSame('2026-12-31', $resident->end_date->format('Y-m-d'));
        $this->assertSame('Pindah', $resident->exit_note);
        $this->assertSame(Room::STATUS_AVAILABLE, $this->room->fresh()->status); // kamar kembali available
        $this->assertSame(User::ROLE_PROSPECTIVE, $tenant->fresh()->role);       // tidak lagi penghuni aktif
        $this->assertDatabaseHas('residents', ['id' => $resident->id]);          // riwayat tetap
    }

    /** @test */
    public function cannot_end_residency_twice(): void
    {
        $resident = Resident::factory()->create(['room_id' => $this->room->id, 'status' => Resident::STATUS_ACTIVE]);

        $this->actingAs($this->admin)->post(route('admin.penghuni.end', $resident));
        $this->actingAs($this->admin)->post(route('admin.penghuni.end', $resident))->assertStatus(422);
    }

    /** @test */
    public function admin_is_not_downgraded_from_admin_when_becoming_resident(): void
    {
        $resident = Resident::factory()->create(['room_id' => $this->room->id, 'user_id' => $this->admin->id, 'status' => Resident::STATUS_ACTIVE]);
        $this->assertSame(User::ROLE_ADMIN, $this->admin->fresh()->role); // tidak diturunkan jadi penghuni
    }
}
