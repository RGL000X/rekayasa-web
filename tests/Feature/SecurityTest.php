<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SecurityTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function csrf_middleware_is_registered_on_web_group(): void
    {
        $middleware = app(Kernel::class)->getMiddlewareGroups()['web'] ?? [];

        $this->assertContains(ValidateCsrfToken::class, $middleware);
    }

    /** @test */
    public function role_is_not_mass_assignable_and_cannot_be_escalated(): void
    {
        // `role` tidak ada di $fillable
        $this->assertNotContains('role', (new User)->getFillable());

        // User::create dengan role=admin → tidak bisa eskalasi
        $user = User::create([
            'name' => 'X', 'email' => 'x@example.com', 'password' => 'rahasia-123456',
            'role' => User::ROLE_ADMIN, 'whatsapp' => '1', 'origin_address' => 'a',
        ]);

        $this->assertSame(User::ROLE_PROSPECTIVE, $user->fresh()->role);
        $this->assertFalse($user->fresh()->isAdmin());
    }

    /** @test */
    public function password_is_hashed_and_hidden(): void
    {
        $user = User::create(['name' => 'X', 'email' => 'p@example.com', 'password' => 'rahasia-123456']);

        $this->assertNotSame('rahasia-123456', $user->fresh()->password);
        $this->assertTrue(Hash::check('rahasia-123456', $user->fresh()->password));
        $this->assertArrayNotHasKey('password', $user->toArray());
        $this->assertArrayNotHasKey('id_card_path', $user->toArray());
    }

    /** @test */
    public function unauthenticated_users_cannot_access_protected_areas(): void
    {
        // area penghuni + admin + file privat
        $this->get('/dashboard')->assertRedirect(route('login'));
        $this->get('/tenant/dashboard')->assertRedirect(route('login'));
        $this->get('/admin/dashboard')->assertRedirect(route('login'));
        $this->get('/admin/laporan')->assertRedirect(route('login'));
        $this->get('/id-card/1')->assertRedirect(route('login'));
        $this->get('/payments/1/proof')->assertRedirect(route('login'));
        $this->post('/logout')->assertRedirect(route('login'));
    }

    /** @test */
    public function no_legacy_inventory_routes_remain(): void
    {
        // inventaris dihapus; tidak ada route lama yang tak berotorisasi
        foreach (['/products', '/stocks', '/transactions'] as $uri) {
            $this->get($uri)->assertNotFound();
        }
    }

    /** @test */
    public function private_file_storage_is_not_the_public_disk(): void
    {
        // disk privat `local`, bukan `public`; tidak ada route `/storage` untuk id-cards/payment-proofs dari app
        $this->assertNotEquals('public', config('filesystems.default'));
        // `public` disk ada terpisah (storage/app/public); KTP/bukti tidak disimpan di sana
        $this->assertNotNull(config('filesystems.disks.local'));
    }
}
