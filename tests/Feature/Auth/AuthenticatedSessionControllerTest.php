<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthenticatedSessionControllerTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function login_screen_is_displayed(): void
    {
        $response = $this->get('/login')->assertOk()
            ->assertSee('Email')
            ->assertSee('Password')
            ->assertSee('login-page-shell', false)
            ->assertSee('login-welcome-panel', false)
            ->assertSee('login-submit-button', false)
            ->assertSee('kost-site-footer', false);

        $this->assertStringContainsString('Lupa password?', $response->getContent());
    }

    /** @test */
    public function users_can_authenticate_with_correct_credentials(): void
    {
        $user = User::factory()->create(['password' => Hash::make('rahasia-kuat-123')]);

        $response = $this->post('/login', ['email' => $user->email, 'password' => 'rahasia-kuat-123']);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    /** @test */
    public function users_cannot_authenticate_with_invalid_password(): void
    {
        $user = User::factory()->create(['password' => Hash::make('rahasia-kuat-123')]);

        $this->post('/login', ['email' => $user->email, 'password' => 'salah'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    /** @test */
    public function login_requires_email_and_password(): void
    {
        $this->post('/login', [])->assertSessionHasErrors(['email', 'password']);
        $this->assertGuest();
    }

    /** @test */
    public function login_is_rate_limited(): void
    {
        $user = User::factory()->create(['password' => Hash::make('rahasia-kuat-123')]);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => $user->email, 'password' => 'salah']);
        }

        $this->post('/login', ['email' => $user->email, 'password' => 'salah'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    /** @test */
    public function users_can_logout(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/logout')->assertRedirect('/');
        $this->assertGuest();
    }

    /** @test */
    public function logout_requires_authentication(): void
    {
        $this->post('/logout')->assertRedirect(route('login'));
    }

    /** @test */
    public function dashboard_requires_authentication(): void
    {
        $this->get('/dashboard')->assertRedirect(route('login'));

        $this->actingAs(User::factory()->create())->get('/dashboard')->assertRedirect(route('prospective.dashboard'));
    }
}
