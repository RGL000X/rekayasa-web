<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RegisteredUserControllerTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function registration_screen_is_displayed(): void
    {
        $this->get('/register')->assertOk()
            ->assertSee('Nama lengkap')
            ->assertSee('Upload KTP')
            ->assertSee('register-page-shell', false)
            ->assertSee('register-fields-grid', false)
            ->assertSee('kost-site-footer', false);
    }

    /** @test */
    public function new_users_can_register_with_valid_data_and_private_ktp(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        $admin = User::factory()->admin()->create();

        $ktp = $this->ktpFile();

        $response = $this->post('/register', [
            'name' => 'Calon Penghuni',
            'email' => 'calon@example.com',
            'whatsapp' => '081234567890',
            'origin_address' => 'Jalan Contoh 1',
            'password' => 'rahasia-kuat-123',
            'password_confirmation' => 'rahasia-kuat-123',
            'id_card' => $ktp,
        ]);

        $response->assertRedirect(route('dashboard'));

        $this->assertDatabaseHas('users', [
            'email' => 'calon@example.com',
            'role' => User::ROLE_PROSPECTIVE,
            'whatsapp' => '081234567890',
            'origin_address' => 'Jalan Contoh 1',
        ]);

        $user = User::where('email', 'calon@example.com')->firstOrFail();

        // Password di-hash, bukan plaintext.
        $this->assertNotSame('rahasia-kuat-123', $user->password);
        $this->assertTrue(Hash::check('rahasia-kuat-123', $user->password));

        // KTP disimpan di disk PRIVAT, nama acak, TIDAK di public; tidak di serialisasi.
        $this->assertNotNull($user->id_card_path);
        $this->assertStringStartsWith('id-cards/', $user->id_card_path);
        Storage::disk('local')->assertExists($user->id_card_path);
        Storage::disk('public')->assertMissing($user->id_card_path);
        $this->assertArrayNotHasKey('id_card_path', $user->toArray());
        $this->assertArrayNotHasKey('password', $user->toArray());

        // Login otomatis setelah registrasi.
        $this->assertAuthenticatedAs($user);
        $notification = DatabaseNotification::where('notifiable_id', $admin->id)->firstOrFail();
        $this->assertSame('account_verification_pending', data_get($notification->data, 'type'));
        $this->assertSame(route('admin.penghuni.verify', $user), data_get($notification->data, 'link'));
    }

    /** @test */
    public function registration_requires_ktp_and_validates_file_type_and_size(): void
    {
        Storage::fake('local');

        $base = [
            'name' => 'Calon', 'email' => 'ktp@example.com', 'whatsapp' => '08123',
            'origin_address' => 'Jalan', 'password' => 'rahasia-kuat-123', 'password_confirmation' => 'rahasia-kuat-123',
        ];

        // KTP wajib.
        $this->post('/register', $base)->assertSessionHasErrors('id_card');

        // Tipe file ditolak.
        $this->post('/register', $base + ['id_card' => UploadedFile::fake()->create('ktp.txt', 10, 'text/plain')])
            ->assertSessionHasErrors('id_card');

        // Ukuran > 5MB ditolak.
        $this->post('/register', $base + ['id_card' => UploadedFile::fake()->create('ktp.jpg', 6000, 'image/jpeg')])
            ->assertSessionHasErrors('id_card');

        // PDF diterima.
        $this->post('/register', $base + ['id_card' => UploadedFile::fake()->create('ktp.pdf', 100, 'application/pdf')])
            ->assertSessionHasNoErrors();

        $this->assertSame(1, User::count());
    }

    /** @test */
    public function registration_validates_required_fields_password_and_unique_email(): void
    {
        Storage::fake('local');

        $this->post('/register', [])->assertSessionHasErrors(['name', 'email', 'whatsapp', 'origin_address', 'password', 'id_card']);

        $ktp = $this->ktpFile();

        // Password tidak cocok.
        $this->post('/register', [
            'name' => 'X', 'email' => 'x@example.com', 'whatsapp' => '08123', 'origin_address' => 'J',
            'password' => 'rahasia-kuat-123', 'password_confirmation' => 'beda', 'id_card' => $ktp,
        ])->assertSessionHasErrors('password');

        // Password lemah.
        $this->post('/register', [
            'name' => 'X', 'email' => 'x@example.com', 'whatsapp' => '08123', 'origin_address' => 'J',
            'password' => '123', 'password_confirmation' => '123', 'id_card' => $ktp,
        ])->assertSessionHasErrors('password');

        // Email tidak valid.
        $this->post('/register', [
            'name' => 'X', 'email' => 'bukan-email', 'whatsapp' => '08123', 'origin_address' => 'J',
            'password' => 'rahasia-kuat-123', 'password_confirmation' => 'rahasia-kuat-123', 'id_card' => $ktp,
        ])->assertSessionHasErrors('email');

        // Email unik.
        User::factory()->create(['email' => 'dup@example.com']);
        $this->post('/register', [
            'name' => 'X', 'email' => 'dup@example.com', 'whatsapp' => '08123', 'origin_address' => 'J',
            'password' => 'rahasia-kuat-123', 'password_confirmation' => 'rahasia-kuat-123',
            'id_card' => $this->ktpFile(),
        ])->assertSessionHasErrors('email');
    }

    /** @test */
    public function registration_cannot_set_role_from_request(): void
    {
        Storage::fake('local');

        $this->post('/register', [
            'name' => 'Sneaky', 'email' => 'sneaky@example.com', 'whatsapp' => '08123', 'origin_address' => 'J',
            'password' => 'rahasia-kuat-123', 'password_confirmation' => 'rahasia-kuat-123',
            'id_card' => $this->ktpFile(),
            'role' => 'admin',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('users', ['email' => 'sneaky@example.com', 'role' => User::ROLE_PROSPECTIVE]);
        $this->assertDatabaseMissing('users', ['email' => 'sneaky@example.com', 'role' => User::ROLE_ADMIN]);
    }

    /**
     * KTP fake sebagai PNG 1x1 valid (tanpa ekstensi GD untuk membuat gambar).
     */
    protected function ktpFile(): UploadedFile
    {
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');

        return UploadedFile::fake()->createWithContent('ktp.png', $png);
    }
}
