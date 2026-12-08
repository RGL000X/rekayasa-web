<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PasswordResetControllerTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function reset_request_screen_is_displayed(): void
    {
        $this->get('/forgot-password')->assertOk();
    }

    /** @test */
    public function reset_link_can_be_requested_for_known_email(): void
    {
        Notification::fake();

        $user = User::factory()->create(['email' => 'reset@example.com']);

        $this->post('/forgot-password', ['email' => 'reset@example.com'])
            ->assertSessionHas('status');

        Notification::assertSentTo($user, ResetPassword::class);
    }

    /** @test */
    public function reset_request_does_not_reveal_unknown_email(): void
    {
        Notification::fake();

        $this->post('/forgot-password', ['email' => 'tidak-ada@example.com'])
            ->assertSessionHas('status');

        Notification::assertNothingSent();
    }

    /** @test */
    public function password_can_be_reset_with_valid_token(): void
    {
        $user = User::factory()->create(['email' => 'reset@example.com', 'password' => Hash::make('lama-12345')]);
        $token = Password::createToken($user);

        $this->get('/reset-password/'.$token.'?email=reset@example.com')->assertOk();

        $this->post('/reset-password', [
            'token' => $token,
            'email' => 'reset@example.com',
            'password' => 'baru-kuat-12345',
            'password_confirmation' => 'baru-kuat-12345',
        ])->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('baru-kuat-12345', $user->fresh()->password));

        // Login dengan password baru.
        $this->post('/login', ['email' => 'reset@example.com', 'password' => 'baru-kuat-12345'])
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();
    }

    /** @test */
    public function password_reset_rejects_invalid_token_and_weak_password(): void
    {
        $user = User::factory()->create(['email' => 'reset@example.com', 'password' => Hash::make('lama-12345')]);

        // Token tidak valid.
        $this->post('/reset-password', [
            'token' => 'token-salah',
            'email' => 'reset@example.com',
            'password' => 'baru-kuat-12345',
            'password_confirmation' => 'baru-kuat-12345',
        ])->assertSessionHasErrors('email');

        // Password tidak cocok.
        $token = Password::createToken($user);
        $this->post('/reset-password', [
            'token' => $token,
            'email' => 'reset@example.com',
            'password' => 'baru-kuat-12345',
            'password_confirmation' => 'beda',
        ])->assertSessionHasErrors('password');

        // Password tetap lama.
        $this->assertTrue(Hash::check('lama-12345', $user->fresh()->password));
    }
}
