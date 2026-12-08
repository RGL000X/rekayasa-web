<?php

namespace Tests\Feature\Admin;

use App\Http\Controllers\Admin\ResidentController;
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
    public function admin_sees_indonesian_roles_with_status_colors_and_can_change_roles(): void
    {
        $prospective = User::factory()->prospective()->create(['name' => 'Calon Satu']);
        $tenant = User::factory()->tenant()->create(['name' => 'Penghuni Satu']);
        $otherAdmin = User::factory()->admin()->create(['name' => 'Admin Lain']);

        $response = $this->actingAs($this->admin)->get(route('admin.penghuni.index'))->assertOk();

        $response->assertSee($prospective->name)
            ->assertSee($tenant->name)
            ->assertSee($otherAdmin->name)
            ->assertSee('Calon penghuni')
            ->assertSee('Penghuni')
            ->assertSee('Admin')
            ->assertSee('text-bg-warning', false)
            ->assertSee('text-bg-success', false)
            ->assertSee('text-bg-primary', false)
            ->assertSee('value="prospective"', false)
            ->assertSee('value="tenant"', false)
            ->assertSee('value="admin"', false);

        $user = User::factory()->prospective()->create();

        foreach ([User::ROLE_PROSPECTIVE, User::ROLE_TENANT, User::ROLE_ADMIN] as $role) {
            $this->actingAs($this->admin)
                ->post(route('admin.penghuni.role.update', $user), ['role' => $role])
                ->assertRedirect(route('admin.penghuni.index'));

            $this->assertSame($role, $user->fresh()->role);
        }

        $this->actingAs($this->admin)
            ->post(route('admin.penghuni.role.update', $user), ['role' => 'superadmin'])
            ->assertSessionHasErrors('role');
    }

    /** @test */
    public function only_admin_can_change_roles(): void
    {
        $user = User::factory()->prospective()->create();

        $this->actingAs(User::factory()->tenant()->create())
            ->post(route('admin.penghuni.role.update', $user), ['role' => User::ROLE_ADMIN])
            ->assertForbidden();

        $this->assertSame(User::ROLE_PROSPECTIVE, $user->fresh()->role);
    }

    /** @test */
    public function verification_button_changes_from_verifikasi_to_lihat_when_verified(): void
    {
        $user = User::factory()->prospective()->create(['name' => 'Calon KTP']);

        $this->actingAs($this->admin)->get(route('admin.penghuni.index'))
            ->assertOk()
            ->assertSee('aria-label="Verifikasi data dan KTP Calon KTP"', false)
            ->assertDontSee('aria-label="Lihat data dan KTP Calon KTP"', false);

        $user->forceFill(['id_card_verified_at' => now()])->save();

        $this->actingAs($this->admin)->get(route('admin.penghuni.index'))
            ->assertOk()
            ->assertSee('aria-label="Lihat data dan KTP Calon KTP"', false)
            ->assertDontSee('aria-label="Verifikasi data dan KTP Calon KTP"', false);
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
    public function valid_ktp_changes_prospective_user_to_penghuni_and_marks_verification(): void
    {
        Storage::fake('local');

        $user = User::factory()->prospective()->create(['id_card_path' => 'id-cards/ktp-valid.png']);
        Storage::disk('local')->put($user->id_card_path, $this->png());

        $this->actingAs($this->admin)
            ->post(route('admin.penghuni.ktp.valid', $user))
            ->assertRedirect(route('admin.penghuni.index'))
            ->assertSessionHas('status');

        $user->refresh();

        $this->assertSame(User::ROLE_TENANT, $user->role);
        $this->assertNotNull($user->id_card_verified_at);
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
