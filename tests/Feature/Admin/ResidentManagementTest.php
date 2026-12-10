<?php

namespace Tests\Feature\Admin;

use App\Models\Booking;
use App\Models\Building;
use App\Models\Complaint;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Resident;
use App\Models\Room;
use App\Models\User;
use App\Services\ResidentService;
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
        $user = User::factory()->prospective()->create([
            'id_card_verified_at' => now(),
            'id_card_verification_status' => User::ID_CARD_VERIFICATION_ACCEPTED,
        ]);
        $booking = Booking::factory()->create(['room_id' => $this->room->id, 'user_id' => $user->id, 'status' => Booking::STATUS_PENDING,
            'start_date' => $start->format('Y-m-d'), 'end_date' => $start->copy()->addMonthNoOverflow()->format('Y-m-d')]);

        $this->assertSame(User::ROLE_PROSPECTIVE, $user->fresh()->role);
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
    public function admin_resident_detail_has_clear_responsive_summary_and_statuses(): void
    {
        $user = User::factory()->tenant()->create([
            'name' => 'Penghuni Detail',
            'email' => 'penghuni.detail@example.test',
        ]);
        $resident = Resident::factory()->create([
            'room_id' => $this->room->id,
            'user_id' => $user->id,
            'start_date' => '2026-12-01',
            'status' => Resident::STATUS_ACTIVE,
            'exit_note' => null,
        ]);

        $this->actingAs($this->admin)->get(route('admin.penghuni.show', $resident))
            ->assertOk()
            ->assertSee('resident-detail-page', false)
            ->assertSee('booking-detail-hero', false)
            ->assertSee('Ringkasan penghuni')
            ->assertSee('Penghuni Detail')
            ->assertSee('penghuni.detail@example.test')
            ->assertSee('Status kamar')
            ->assertSee('Aktif')
            ->assertSee('Tersedia')
            ->assertSee('01/12/2026')
            ->assertSee('Belum ditentukan')
            ->assertSee('Tidak ada catatan')
            ->assertSee(route('admin.penghuni.index'), false);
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

        $response->assertSee('Calon Penghuni')
            ->assertSee($user->name)
            ->assertSee($user->email)
            ->assertSee($user->whatsapp)
            ->assertSee('Belum diverifikasi')
            ->assertSee('Verifikasi')
            ->assertSee(route('admin.penghuni.verify', $user), false)
            ->assertDontSee('Tambah Penghuni')
            ->assertSee('Penghuni Lain');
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
            ->assertSee('ktp-review-layout', false)
            ->assertSee('Panduan pemeriksaan')
            ->assertSee('Keputusan verifikasi')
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
            ->assertSee('Verifikasi keberadaan dan kebenaran KTP belum dapat dilakukan')
            ->assertSee('ktp-document-placeholder-danger', false)
            ->assertDontSee('Keputusan verifikasi');

        $this->actingAs(User::factory()->tenant()->create())->get(route('admin.penghuni.verify', $user))->assertForbidden();
    }

    /** @test */
    public function admin_penghuni_has_two_dynamic_lists_with_requested_fields_and_statuses(): void
    {
        $room = Room::factory()->create(['building_id' => $this->room->building_id, 'number' => 'A01']);
        $verifiedActive = User::factory()->tenant()->create([
            'name' => 'Penghuni Aktif',
            'email' => 'aktif@example.com',
            'whatsapp' => '081111111111',
            'id_card_verified_at' => now(),
        ]);
        $activeResident = Resident::factory()->create([
            'user_id' => $verifiedActive->id,
            'room_id' => $room->id,
            'start_date' => '2026-12-01',
            'status' => Resident::STATUS_ACTIVE,
        ]);
        $unverifiedInactive = User::factory()->tenant()->create([
            'name' => 'Penghuni Nonaktif',
            'email' => 'nonaktif@example.com',
            'whatsapp' => '082222222222',
            'id_card_verified_at' => null,
        ]);

        $calonMenunggu = User::factory()->prospective()->create([
            'name' => 'Calon Menunggu',
            'email' => 'menunggu@example.com',
            'whatsapp' => '083333333333',
            'id_card_verified_at' => now(),
        ]);
        Booking::factory()->create(['user_id' => $calonMenunggu->id, 'room_id' => $room->id, 'status' => Booking::STATUS_PENDING]);
        $calonDitolak = User::factory()->prospective()->create([
            'name' => 'Calon Ditolak',
            'email' => 'ditolak@example.com',
            'whatsapp' => '084444444444',
        ]);
        Booking::factory()->create(['user_id' => $calonDitolak->id, 'room_id' => $room->id, 'status' => Booking::STATUS_REJECTED]);

        $html = $this->actingAs($this->admin)->get(route('admin.penghuni.index'))->assertOk()->getContent();

        $this->assertSame(2, substr_count($html, 'data-dynamic-list-items'));
        $this->assertSame(2, substr_count($html, '<table'));
        $this->assertStringNotContainsString('table-responsive', $html);
        $this->assertStringContainsString('admin-data-table', $html);
        $this->assertStringContainsString('Penghuni</h2>', $html);
        $this->assertStringContainsString('Calon Penghuni</h2>', $html);

        foreach (['Nama Penghuni', 'Kamar', 'Tanggal Masuk', 'No. HP', 'KTP', 'Status', 'Verifikasi'] as $field) {
            $this->assertStringContainsString($field, $html);
        }
        foreach (['Kamar Tujuan', 'Menunggu', 'Ditolak'] as $text) {
            $this->assertStringContainsString($text, $html);
        }

        $this->assertStringContainsString('Penghuni Aktif', $html);
        $this->assertStringContainsString('Penghuni Nonaktif', $html);
        $this->assertStringContainsString('A01', $html);
        $this->assertStringContainsString('01/12/2026', $html);
        $this->assertStringContainsString('No. HP', $html);
        $this->assertStringContainsString('aktif@example.com', $html);
        $this->assertStringContainsString('081111111111', $html);
        $this->assertStringContainsString('Sudah diverifikasi', $html);
        $this->assertStringContainsString('Belum diverifikasi', $html);
        $this->assertStringContainsString('Aktif', $html);
        $this->assertStringContainsString('Tidak aktif', $html);
        $this->assertStringContainsString('Lihat Detail', $html);
        $this->assertStringContainsString('admin-management-hero', $html);
        $this->assertStringContainsString('admin-compact-actions', $html);
        $this->assertStringContainsString('Aksi lainnya untuk Penghuni Aktif', $html);
        $this->assertStringContainsString(route('admin.penghuni.show', $activeResident), $html);
        $this->assertStringContainsString('Calon Menunggu', $html);
        $this->assertStringContainsString('Calon Ditolak', $html);
        $this->assertStringContainsString('Verifikasi', $html);
    }

    /** @test */
    public function active_penghuni_has_styled_action_modals_without_nested_confirmation(): void
    {
        $tenant = User::factory()->tenant()->create(['name' => 'Penghuni Bermasalah']);
        $resident = Resident::factory()->create(['room_id' => $this->room->id, 'user_id' => $tenant->id, 'status' => Resident::STATUS_ACTIVE]);
        $this->room->update(['status' => Room::STATUS_OCCUPIED]);

        $html = $this->actingAs($this->admin)->get(route('admin.penghuni.index'))->assertOk()->getContent();

        $this->assertStringContainsString(e(route('admin.penghuni.deactivate', $resident)), $html);
        $this->assertStringContainsString(e(route('admin.penghuni.evict', $resident)), $html);
        $this->assertStringContainsString('Nonaktifkan', $html);
        $this->assertStringContainsString('Usir', $html);
        $this->assertStringContainsString('Alasan nonaktifkan (wajib)', $html);
        $this->assertStringContainsString('Alasan diusir (wajib)', $html);
        $this->assertStringContainsString('name="reason"', $html);
        $this->assertStringContainsString('required', $html);
        $this->assertStringContainsString('name="grace_days"', $html);
        $this->assertStringContainsString('min="1"', $html);
        $this->assertStringContainsString('max="2"', $html);
        $this->assertStringContainsString('Maksimal 2 hari', $html);
        $this->assertStringContainsString('kost-resident-action-modal', $html);
        $this->assertStringContainsString('kost-modal-icon-danger', $html);
        $this->assertStringNotContainsString('data-confirm-title="Nonaktifkan penghuni"', $html);
        $this->assertStringNotContainsString('data-confirm-title="Usir penghuni"', $html);
        $this->assertStringContainsString('name="_token"', $html);
    }

    /** @test */
    public function admin_can_deactivate_active_resident_with_reason_and_max_two_day_reactivation_window(): void
    {
        $tenant = User::factory()->tenant()->create();
        $resident = Resident::factory()->create(['room_id' => $this->room->id, 'user_id' => $tenant->id, 'status' => Resident::STATUS_ACTIVE]);
        $this->room->update(['status' => Room::STATUS_OCCUPIED]);

        $this->actingAs($this->admin)->post(route('admin.penghuni.deactivate', $resident), [])->assertSessionHasErrors('reason');
        $this->actingAs($this->admin)->post(route('admin.penghuni.deactivate', $resident), ['reason' => 'x', 'grace_days' => 3])->assertSessionHasErrors('grace_days');
        $this->actingAs($this->admin)->post(route('admin.penghuni.deactivate', $resident), ['reason' => 'x', 'grace_days' => 0])->assertSessionHasErrors('grace_days');

        $this->actingAs($this->admin)->post(route('admin.penghuni.deactivate', $resident), [
            'reason' => 'Menunggu pembayaran bermasalah.',
            'grace_days' => 2,
        ])->assertRedirect(route('admin.penghuni.index'));

        $resident->refresh();
        $this->assertSame(Resident::STATUS_DEACTIVATED, $resident->status);
        $this->assertSame('Menunggu pembayaran bermasalah.', $resident->exit_note);
        $this->assertNotNull($resident->reactivation_deadline);
        $this->assertLessThanOrEqual(Carbon::now()->addDays(2)->timestamp, $resident->reactivation_deadline->timestamp);
        $this->assertGreaterThan(Carbon::now()->addDay()->timestamp, $resident->reactivation_deadline->timestamp);
        $this->assertSame(Room::STATUS_OCCUPIED, $this->room->fresh()->status);
        $this->assertSame(User::ROLE_TENANT, $tenant->fresh()->role);
    }

    /** @test */
    public function admin_can_evict_active_resident_with_reason_frees_room_deletes_account_and_keeps_history(): void
    {
        $tenant = User::factory()->tenant()->create();
        $tenantId = $tenant->id;
        $resident = Resident::factory()->create(['room_id' => $this->room->id, 'user_id' => $tenant->id, 'status' => Resident::STATUS_ACTIVE]);
        $residentId = $resident->id;
        $this->room->update(['status' => Room::STATUS_OCCUPIED]);

        $booking = Booking::factory()->create(['room_id' => $this->room->id, 'user_id' => $tenant->id]);
        $invoice = Invoice::factory()->create(['resident_id' => $resident->id]);
        $payment = Payment::factory()->create(['invoice_id' => $invoice->id, 'user_id' => $tenant->id]);
        $complaint = Complaint::factory()->create(['room_id' => $this->room->id, 'user_id' => $tenant->id]);

        $this->actingAs($this->admin)->post(route('admin.penghuni.evict', $resident), [])->assertSessionHasErrors('reason');

        $this->actingAs($this->admin)->post(route('admin.penghuni.evict', $resident), [
            'reason' => 'Kerusakan dan pelanggaran ketentuan.',
        ])->assertRedirect(route('admin.penghuni.index'));

        $resident->refresh();
        $this->assertSame(Resident::STATUS_EVICTED, $resident->status);
        $this->assertSame('Kerusakan dan pelanggaran ketentuan.', $resident->exit_note);
        $this->assertNotNull($resident->end_date);
        $this->assertSame(Room::STATUS_AVAILABLE, $this->room->fresh()->status);
        $this->assertDatabaseMissing('users', ['id' => $tenantId]);
        $this->assertDatabaseHas('residents', ['id' => $residentId, 'status' => Resident::STATUS_EVICTED]);
        $this->assertDatabaseHas('bookings', ['id' => $booking->id, 'user_id' => null]);
        $this->assertDatabaseHas('payments', ['id' => $payment->id, 'user_id' => null]);
        $this->assertDatabaseHas('complaints', ['id' => $complaint->id, 'user_id' => null]);
    }

    /** @test */
    public function expired_deactivated_reactivation_releases_room_after_max_two_days_without_deleting_history(): void
    {
        $tenant = User::factory()->tenant()->create();
        $resident = Resident::factory()->create(['room_id' => $this->room->id, 'user_id' => $tenant->id, 'status' => Resident::STATUS_ACTIVE]);
        $this->room->update(['status' => Room::STATUS_OCCUPIED]);

        app(ResidentService::class)->deactivate($resident, 'Masalah sementara', 2);
        $resident->refresh();
        $this->assertSame(Room::STATUS_OCCUPIED, $this->room->fresh()->status);

        $resident->forceFill(['reactivation_deadline' => Carbon::now()->subMinute()])->save();
        $this->artisan('kost:release-expired-reactivation')->assertSuccessful();

        $resident->refresh();
        $this->assertSame(Resident::STATUS_ENDED, $resident->status);
        $this->assertSame(Room::STATUS_AVAILABLE, $this->room->fresh()->status);
        $this->assertDatabaseHas('residents', ['id' => $resident->id]);
        $this->assertSame(User::ROLE_PROSPECTIVE, $tenant->fresh()->role);
    }

    /** @test */
    public function admin_can_add_resident_manually_with_validation_and_consistency(): void
    {
        $tenant = User::factory()->prospective()->create(['id_card_verified_at' => now()]);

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
