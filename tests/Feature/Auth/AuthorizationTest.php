<?php

namespace Tests\Feature\Auth;

use App\Models\Booking;
use App\Models\Complaint;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Resident;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AuthorizationTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function guests_are_redirected_to_login_on_protected_routes(): void
    {
        $this->get('/dashboard')->assertRedirect(route('login'));
        $this->get('/admin/dashboard')->assertRedirect(route('login'));
        $this->get('/tenant/dashboard')->assertRedirect(route('login'));
        $this->get('/prospective/dashboard')->assertRedirect(route('login'));
        $this->post('/logout')->assertRedirect(route('login'));
    }

    /** @test */
    public function dashboard_is_dispatched_by_role(): void
    {
        $this->actingAs(User::factory()->admin()->create())->get('/dashboard')->assertRedirect(route('admin.dashboard'));
        $this->actingAs(User::factory()->tenant()->create())->get('/dashboard')->assertRedirect(route('tenant.dashboard'));
        $this->actingAs(User::factory()->prospective()->create())->get('/dashboard')->assertRedirect(route('prospective.dashboard'));
    }

    /** @test */
    public function admin_area_requires_admin_role(): void
    {
        $this->actingAs(User::factory()->admin()->create())->get('/admin/dashboard')->assertOk();
        $this->actingAs(User::factory()->tenant()->create())->get('/admin/dashboard')->assertForbidden();
        $this->actingAs(User::factory()->prospective()->create())->get('/admin/dashboard')->assertForbidden();
    }

    /** @test */
    public function tenant_area_requires_tenant_role(): void
    {
        $this->actingAs(User::factory()->tenant()->create())->get('/tenant/dashboard')->assertOk();
        $this->actingAs(User::factory()->prospective()->create())->get('/tenant/dashboard')->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->get('/tenant/dashboard')->assertForbidden();
    }

    /** @test */
    public function prospective_area_requires_prospective_role(): void
    {
        $this->actingAs(User::factory()->prospective()->create())->get('/prospective/dashboard')->assertOk();
        $this->actingAs(User::factory()->tenant()->create())->get('/prospective/dashboard')->assertForbidden();
    }

    /** @test */
    public function admin_has_full_access_via_gate(): void
    {
        $admin = User::factory()->admin()->create();
        $booking = Booking::factory()->create();

        $this->assertTrue(Gate::forUser($admin)->allows('approve', $booking));
        $this->assertTrue(Gate::forUser($admin)->allows('viewAny', User::class));
        $this->assertTrue(Gate::forUser($admin)->allows('view', $booking->user));
    }

    /** @test */
    public function booking_policy_restricts_by_ownership_and_role(): void
    {
        $owner = User::factory()->prospective()->create();
        $other = User::factory()->tenant()->create();
        $booking = Booking::factory()->create(['user_id' => $owner->id, 'status' => Booking::STATUS_PENDING]);

        $this->assertTrue(Gate::forUser($owner)->allows('view', $booking));
        $this->assertFalse(Gate::forUser($other)->allows('view', $booking));

        // cancel hanya pemilik bila pending; approve/reject hanya admin.
        $this->assertTrue(Gate::forUser($owner)->allows('cancel', $booking));
        $this->assertFalse(Gate::forUser($other)->allows('cancel', $booking));
        $this->assertFalse(Gate::forUser($owner)->allows('approve', $booking));
        $this->assertFalse(Gate::forUser($owner)->allows('reject', $booking));

        // create booking: calon penghuni/penghuni.
        $this->assertTrue(Gate::forUser($owner)->allows('create', Booking::class));
        $this->assertTrue(Gate::forUser($other)->allows('create', Booking::class));
    }

    /** @test */
    public function payment_policy_restricts_by_ownership_and_role(): void
    {
        $tenant = User::factory()->tenant()->create();
        $other = User::factory()->tenant()->create();
        $payment = Payment::factory()->create(['user_id' => $tenant->id]);

        $this->assertTrue(Gate::forUser($tenant)->allows('view', $payment));
        $this->assertFalse(Gate::forUser($other)->allows('view', $payment));
        $this->assertTrue(Gate::forUser($tenant)->allows('create', Payment::class));
        $this->assertFalse(Gate::forUser(User::factory()->prospective()->create())->allows('create', Payment::class));
        $this->assertFalse(Gate::forUser($tenant)->allows('verify', $payment));
        $this->assertTrue(Gate::forUser($tenant)->allows('viewProof', $payment));
        $this->assertFalse(Gate::forUser($other)->allows('viewProof', $payment));
    }

    /** @test */
    public function complaint_and_invoice_and_resident_policies_restrict_access(): void
    {
        $tenant = User::factory()->tenant()->create();
        $other = User::factory()->tenant()->create();
        $resident = Resident::factory()->create(['user_id' => $tenant->id]);
        $invoice = Invoice::factory()->create(['resident_id' => $resident->id]);
        $complaint = Complaint::factory()->create(['user_id' => $tenant->id]);

        $this->assertTrue(Gate::forUser($tenant)->allows('view', $invoice));
        $this->assertFalse(Gate::forUser($other)->allows('view', $invoice));
        $this->assertTrue(Gate::forUser($tenant)->allows('view', $resident));
        $this->assertFalse(Gate::forUser($other)->allows('view', $resident));
        $this->assertTrue(Gate::forUser($tenant)->allows('view', $complaint));
        $this->assertFalse(Gate::forUser($other)->allows('view', $complaint));
        $this->assertTrue(Gate::forUser($tenant)->allows('create', Complaint::class));
        $this->assertFalse(Gate::forUser($tenant)->allows('update', $complaint)); // status hanya admin
    }

    /** @test */
    public function role_change_is_admin_only(): void
    {
        $user = User::factory()->tenant()->create();

        $this->assertTrue(Gate::forUser(User::factory()->admin()->create())->allows('changeRole', $user));
        $this->assertFalse(Gate::forUser($user)->allows('changeRole', $user));
        $this->assertFalse(Gate::forUser(User::factory()->tenant()->create())->allows('changeRole', $user));
    }

    /** @test */
    public function ktp_is_private_and_authorized(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $user = User::factory()->create(['id_card_path' => 'id-cards/ktp.png']);
        $other = User::factory()->create();
        $admin = User::factory()->admin()->create();

        Storage::disk('local')->put('id-cards/ktp.png', 'fake-ktp-bytes');

        // Tidak publik.
        Storage::disk('public')->assertMissing('id-cards/ktp.png');

        // Guest dialihkan login.
        $this->get(route('user.id-card', $user))->assertRedirect(route('login'));

        // User lain 403; pemilik & admin 200; tanpa KTP 404.
        $this->actingAs($other)->get(route('user.id-card', $user))->assertForbidden();
        $this->actingAs($user)->get(route('user.id-card', $user))->assertOk();
        $this->actingAs($admin)->get(route('user.id-card', $user))->assertOk();
        $this->actingAs($admin)->get(route('user.id-card', $other))->assertNotFound();

        // Tidak terserialisasi.
        $this->assertArrayNotHasKey('id_card_path', $user->toArray());
    }

    /** @test */
    public function payment_proof_is_private_and_authorized(): void
    {
        Storage::fake('local');

        $tenant = User::factory()->tenant()->create();
        $other = User::factory()->tenant()->create();
        $payment = Payment::factory()->create(['user_id' => $tenant->id, 'proof_path' => 'payment-proofs/proof.png']);

        Storage::disk('local')->put('payment-proofs/proof.png', 'fake-proof');

        $this->get(route('payment.proof', $payment))->assertRedirect(route('login'));
        $this->actingAs($other)->get(route('payment.proof', $payment))->assertForbidden();
        $this->actingAs($tenant)->get(route('payment.proof', $payment))->assertOk();
        $this->actingAs(User::factory()->admin()->create())->get(route('payment.proof', $payment))->assertOk();
    }
}
