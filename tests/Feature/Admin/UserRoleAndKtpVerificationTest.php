<?php

namespace Tests\Feature\Admin;

use App\Http\Controllers\Admin\ResidentController;
use App\Models\Booking;
use App\Models\Resident;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UserRoleAndKtpVerificationTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
    }

    /** @test */
    public function admin_sees_indonesian_roles_with_status_colors_without_direct_role_change(): void
    {
        $prospective = User::factory()->prospective()->create(['name' => 'Calon Satu']);
        $tenant = User::factory()->tenant()->create(['name' => 'Penghuni Satu']);

        $response = $this->actingAs($this->admin)->get(route('admin.penghuni.index'))->assertOk();

        $response->assertSee($prospective->name)
            ->assertSee($tenant->name)
            ->assertSee('Calon Penghuni')
            ->assertSee('Penghuni')
            ->assertSee('Admin')
            ->assertSee('admin-status-warning', false)
            ->assertSee('admin-status-neutral', false)
            ->assertDontSee('Simpan peran')
            ->assertDontSee('name="role"', false)
            ->assertDontSee('role-'.$prospective->id, false);
    }

    /** @test */
    public function admin_cannot_change_own_role_directly_or_through_ktp_verification(): void
    {
        Storage::fake('local');

        $this->admin->forceFill(['id_card_path' => 'id-cards/admin-ktp.png'])->save();
        Storage::disk('local')->put($this->admin->id_card_path, $this->png());

        $this->actingAs($this->admin)
            ->post('/admin/penghuni/'.$this->admin->id.'/role', ['role' => User::ROLE_PROSPECTIVE])
            ->assertNotFound();

        $this->actingAs($this->admin)
            ->post(route('admin.penghuni.ktp.valid', $this->admin))
            ->assertRedirect(route('admin.penghuni.index'));

        $this->assertSame(User::ROLE_ADMIN, $this->admin->fresh()->role);
    }

    /** @test */
    public function ktp_verification_action_is_only_rendered_for_calon_penghuni(): void
    {
        $user = User::factory()->tenant()->create(['name' => 'Calon KTP']);

        $this->actingAs($this->admin)->get(route('admin.penghuni.index'))
            ->assertOk()
            ->assertSee('aria-label="Lihat Detail Calon KTP"', false)
            ->assertDontSee('aria-label="Verifikasi data dan KTP Calon KTP"', false)
            ->assertDontSee('Verifikasi KTP', false);
    }

    /** @test */
    public function admin_verification_page_can_open_and_download_ktp(): void
    {
        Storage::fake('local');

        $user = User::factory()->prospective()->create(['id_card_path' => 'id-cards/ktp-test.png']);
        Storage::disk('local')->put($user->id_card_path, $this->png());

        $this->actingAs($this->admin)->get(route('admin.penghuni.verify', $user))
            ->assertOk()
            ->assertSee('Foto KTP '.$user->name, false)
            ->assertSee('Unduh KTP')
            ->assertSee(route('user.id-card.download', $user), false)
            ->assertSee('Valid')
            ->assertSee('Tidak Valid');

        $response = $this->actingAs($this->admin)->get(route('user.id-card.download', $user))->assertOk();
        $contentDisposition = $response->headers->get('Content-Disposition', '');

        $this->assertStringContainsString('attachment', $contentDisposition);
        $this->assertStringContainsString('KTP-'.$user->id.'.png', $contentDisposition);
    }

    /** @test */
    public function valid_ktp_verifies_prospective_user_without_activating_a_resident(): void
    {
        Storage::fake('local');

        $user = User::factory()->prospective()->create(['id_card_path' => 'id-cards/ktp-valid.png']);
        Storage::disk('local')->put($user->id_card_path, $this->png());

        $this->actingAs($this->admin)
            ->post(route('admin.penghuni.ktp.valid', $user))
            ->assertRedirect(route('admin.penghuni.index'))
            ->assertSessionHas('status');

        $user->refresh();

        $this->assertSame(User::ROLE_PROSPECTIVE, $user->role);
        $this->assertNotNull($user->id_card_verified_at);
        $notification = $user->notifications()->latest()->firstOrFail();
        $this->assertSame('id_card_verified', data_get($notification->data, 'type'));
        $this->assertSame(route('prospective.dashboard'), data_get($notification->data, 'link'));
        $this->assertDatabaseMissing('residents', ['user_id' => $user->id]);
        $this->actingAs($user)->getJson(route('notifications.feed'))
            ->assertJsonFragment([
                'type' => 'id_card_verified',
                'type_label' => 'KTP terverifikasi',
                'icon' => 'bi-shield-check',
            ]);
        $this->actingAs($this->admin)->get(route('admin.penghuni.index'))
            ->assertOk()
            ->assertSee('Siap booking');
    }

    /** @test */
    public function verified_applicant_becomes_active_only_after_booking_is_approved(): void
    {
        Storage::fake('local');

        $user = User::factory()->prospective()->create(['id_card_path' => 'id-cards/ktp-promoted.png']);
        Storage::disk('local')->put($user->id_card_path, $this->png());
        $room = Room::factory()->create(['status' => Room::STATUS_AVAILABLE]);
        $booking = Booking::factory()->create([
            'room_id' => $room->id,
            'user_id' => $user->id,
            'status' => Booking::STATUS_PENDING,
        ]);

        $this->actingAs($user)->get(route('prospective.dashboard'))->assertOk();
        $this->actingAs($this->admin)->post(route('admin.penghuni.ktp.valid', $user));

        $this->actingAs($user->fresh())
            ->get(route('prospective.dashboard'))
            ->assertOk()
            ->assertDontSee('id="tenantActivationWelcomeModal"', false);

        $this->assertSame(User::ROLE_PROSPECTIVE, $user->fresh()->role);
        $this->assertDatabaseMissing('residents', ['user_id' => $user->id]);

        $this->actingAs($this->admin)->post(route('admin.bookings.approve', $booking))
            ->assertRedirect(route('admin.bookings.index'));

        $this->assertSame(User::ROLE_TENANT, $user->fresh()->role);
        $this->assertDatabaseHas('residents', [
            'user_id' => $user->id,
            'room_id' => $room->id,
            'status' => Resident::STATUS_ACTIVE,
        ]);

        $this->actingAs($user->fresh())
            ->get(route('prospective.dashboard'))
            ->assertRedirect(route('tenant.dashboard'))
            ->assertSessionHas('tenant_activation_welcome', true);

        $this->actingAs($user->fresh())->get(route('tenant.dashboard'))
            ->assertOk()
            ->assertSee('id="tenantActivationWelcomeModal"', false)
            ->assertSee('Anda resmi menjadi penghuni')
            ->assertSee('Kost Rancang');

        $this->actingAs($user->fresh())->get(route('prospective.dashboard'))
            ->assertRedirect(route('tenant.dashboard'));

        $this->actingAs($user->fresh())->get(route('tenant.dashboard'))
            ->assertOk()
            ->assertDontSee('id="tenantActivationWelcomeModal"', false);
    }

    /** @test */
    public function legacy_verified_tenant_without_a_resident_is_returned_to_the_prospective_role(): void
    {
        $legacyVerifiedUser = User::factory()->tenant()->create(['id_card_verified_at' => now()]);
        $existingResident = User::factory()->tenant()->create(['id_card_verified_at' => now()]);
        Resident::factory()->create(['user_id' => $existingResident->id]);

        $migration = require database_path('migrations/2026_12_10_110000_keep_ktp_verified_users_prospective_until_booking.php');
        $migration->up();

        $this->assertSame(User::ROLE_PROSPECTIVE, $legacyVerifiedUser->fresh()->role);
        $this->assertSame(User::ROLE_TENANT, $existingResident->fresh()->role);

        $newVerifiedApplicant = User::factory()->prospective()->create(['id_card_verified_at' => now()]);
        $migration->down();

        $this->assertSame(User::ROLE_PROSPECTIVE, $newVerifiedApplicant->fresh()->role);
    }

    /** @test */
    public function invalid_ktp_keeps_user_as_calon_penghuni_and_gives_indonesian_information(): void
    {
        $user = User::factory()->prospective()->create([
            'id_card_path' => 'id-cards/ktp-invalid.png',
            'id_card_verified_at' => now(),
        ]);

        $response = $this->actingAs($this->admin)
            ->post(route('admin.penghuni.ktp.invalid', $user))
            ->assertRedirect(route('admin.penghuni.verify', $user))
            ->assertSessionHas('invalid', ResidentController::KTP_INVALID_MESSAGE);

        $user->refresh();

        $this->assertSame(User::ROLE_PROSPECTIVE, $user->role);
        $this->assertNull($user->id_card_verified_at);

        $response->assertSessionHas('invalid');
    }

    /** @test */
    public function invalid_message_is_rendered_and_non_admins_cannot_verify_ktp(): void
    {
        $user = User::factory()->prospective()->create(['id_card_path' => 'id-cards/ktp.png']);

        $this->actingAs($this->admin)
            ->post(route('admin.penghuni.ktp.invalid', $user))
            ->assertSessionHas('invalid', ResidentController::KTP_INVALID_MESSAGE);

        $this->actingAs($this->admin)->get(route('admin.penghuni.verify', $user))
            ->assertOk()
            ->assertSee(ResidentController::KTP_INVALID_MESSAGE);

        $this->actingAs(User::factory()->tenant()->create())
            ->post(route('admin.penghuni.ktp.valid', $user))
            ->assertForbidden();
    }

    private function png(): string
    {
        return base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
    }
}
