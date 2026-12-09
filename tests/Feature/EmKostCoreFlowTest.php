<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Building;
use App\Models\Complaint;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Resident;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * I.2 — Alur inti eM-Kost lintas peran + akses tidak sah + validasi + unggahan + perhitungan.
 * SQLite :memory: (phpunit.xml) / DB test terisolasi. Kegagalan baseline lama beda dari regresi.
 */
class EmKostCoreFlowTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function full_em_kost_core_flow_across_roles(): void
    {
        Storage::fake('local');

        // --- Fondasi kost ---
        $admin = User::factory()->admin()->create();
        $room = Room::factory()->create(['building_id' => Building::factory()->create()->id, 'monthly_rent' => 1000000, 'status' => Room::STATUS_AVAILABLE]);

        // --- 1. Calon penghuni registrasi (KTP privat) ---
        $this->post('/register', [
            'name' => 'Calon', 'email' => 'calon@example.com', 'whatsapp' => '08123', 'origin_address' => 'Jalan',
            'password' => 'rahasia-kuat-123', 'password_confirmation' => 'rahasia-kuat-123',
            'id_card' => $this->png('ktp.png'),
        ])->assertRedirect(route('dashboard'));

        $prospective = User::where('email', 'calon@example.com')->firstOrFail();
        $this->assertSame(User::ROLE_PROSPECTIVE, $prospective->role);
        $this->assertNotNull($prospective->id_card_path);
        Storage::disk('local')->assertExists($prospective->id_card_path);

        // dashboard calon penghuni (H.1)
        $this->actingAs($prospective)->get(route('prospective.dashboard'))->assertOk();
        // katalog + detail publik (D.1/D.2)
        $this->get('/kamar')->assertOk();
        $this->get(route('kamar.show', $room))->assertOk();

        // --- 2. Pengajuan booking (E.1) ---
        $start = Carbon::today()->addDay();
        $this->actingAs($prospective)->post(route('booking.store', $room), ['start_date' => $start->format('Y-m-d')])->assertRedirect();
        $booking = Booking::where('user_id', $prospective->id)->firstOrFail();
        $this->assertSame('pending', $booking->status);

        // --- 3. Admin memverifikasi KTP + menyetujui (E.2/E.3 + verifikasi pengguna) ---
        $this->actingAs($admin)->post(route('admin.penghuni.ktp.valid', $prospective))->assertRedirect();
        $this->actingAs($admin)->post(route('admin.bookings.approve', $booking))->assertRedirect();
        $booking->refresh();
        $this->assertSame('approved', $booking->status);
        $this->assertSame(Room::STATUS_OCCUPIED, $room->fresh()->status);
        $this->assertSame(User::ROLE_TENANT, $prospective->fresh()->role); // calon penghuni → penghuni
        $this->assertDatabaseHas('residents', ['user_id' => $prospective->id, 'room_id' => $room->id, 'status' => 'active']);
        // notifikasi in-app (G.2)
        $this->assertTrue(DatabaseNotification::where('notifiable_id', $prospective->id)->exists());

        $tenant = $prospective->fresh();

        // --- 4. Generate tagihan (F.1); siklus + H+5 + sewa kamar saja; tidak duplikat ---
        $resident = Resident::where('user_id', $tenant->id)->firstOrFail();
        $this->artisan('kost:generate-invoices', ['--date' => $resident->start_date->copy()->addDays(10)->format('Y-m-d')])->assertSuccessful();
        $invoice = Invoice::where('resident_id', $resident->id)->firstOrFail();
        $this->assertSame('unpaid', $invoice->status);
        $this->assertSame('1000000.00', $invoice->total_amount); // sewa kamar saja
        $this->assertSame($invoice->period_start->copy()->addDays(5)->format('Y-m-d'), $invoice->due_date->format('Y-m-d')); // H+5
        // tidak duplikat
        $this->artisan('kost:generate-invoices', ['--date' => $resident->start_date->copy()->addDays(10)->format('Y-m-d')])->assertSuccessful();
        $this->assertSame(1, Invoice::where('resident_id', $resident->id)->count());

        // --- 5. Penghuni konfirmasi pembayaran (F.2); transfer + bukti privat ---
        $this->actingAs($tenant)->post(route('tenant.payments.store', $invoice), [
            'method' => 'transfer', 'amount' => 1000000, 'paid_at' => Carbon::today()->format('Y-m-d'), 'sender_name' => 'Calon',
            'proof' => $this->png('bukti.png'),
        ])->assertRedirect(route('tenant.payments'));
        $payment = Payment::where('invoice_id', $invoice->id)->firstOrFail();
        $this->assertSame('pending', $payment->status);
        Storage::disk('local')->assertExists($payment->proof_path);
        $this->assertSame('unpaid', $invoice->fresh()->status); // belum lunas

        // riwayat penghuni (F.4) hanya milik sendiri
        $this->actingAs($tenant)->get(route('tenant.payments'))->assertOk()->assertSee('Menunggu verifikasi');

        // --- 6. Admin verifikasi pembayaran (F.3); invoice lunas ---
        $this->actingAs($admin)->post(route('admin.pembayaran.verify', $payment))->assertRedirect(route('admin.pembayaran.index'));
        $this->assertSame('accepted', $payment->fresh()->status);
        $this->assertSame('paid', $invoice->fresh()->status);

        // --- 7. Keluhan (G.1); kamar otomatis; status Diajukan→Diproses→Selesai ---
        $this->actingAs($tenant)->post(route('tenant.keluhan.store'), ['title' => 'Kamar Mandi rusak', 'description' => 'Kamar mandi tidak dapat digunakan'])->assertRedirect();
        $complaint = Complaint::where('user_id', $tenant->id)->firstOrFail();
        $this->assertSame($room->id, $complaint->room_id); // kamar otomatis
        $this->actingAs($admin)->put(route('admin.keluhan.update', $complaint), ['status' => 'processing']);
        $this->actingAs($admin)->put(route('admin.keluhan.update', $complaint), ['status' => 'resolved', 'handling_note' => 'Selesai']);
        $this->assertSame('resolved', $complaint->fresh()->status);

        // --- 8. Dashboard penghuni (H.2) + admin (H.3) ---
        $this->actingAs($tenant)->get(route('tenant.dashboard'))->assertOk();
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();

        // --- 9. Laporan keuangan bulanan (H.4); diterima konsisten dengan transaksi ---
        $period = $invoice->period_start->format('Y-m');
        $this->actingAs($admin)->get(route('admin.laporan.index', ['period' => $period]))->assertOk()->assertSee('Rp 1.000.000');
    }

    /** @test */
    public function unauthorized_access_is_denied_across_roles(): void
    {
        $prospective = User::factory()->prospective()->create();
        $tenantA = User::factory()->tenant()->create();
        $tenantB = User::factory()->tenant()->create();
        $admin = User::factory()->admin()->create();
        $room = Room::factory()->create(['building_id' => Building::factory()->create()->id]);

        // guest
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
        $this->get(route('tenant.dashboard'))->assertRedirect(route('login'));

        // calon penghuni tidak bisa area penghuni/admin
        $this->actingAs($prospective)->get(route('tenant.dashboard'))->assertForbidden();
        $this->actingAs($prospective)->get(route('admin.dashboard'))->assertForbidden();

        // penghuni tidak bisa area admin/calon penghuni
        $this->actingAs($tenantA)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($tenantA)->get(route('prospective.dashboard'))->assertForbidden();

        // admin tidak bisa area penghuni/calon (role strict)
        $this->actingAs($admin)->get(route('tenant.dashboard'))->assertForbidden();

        // penghuni tidak bisa data penghuni lain
        $invoiceB = Invoice::factory()->create(['resident_id' => Resident::factory()->create(['user_id' => $tenantB->id, 'room_id' => $room->id])->id]);
        $this->actingAs($tenantA)->post(route('tenant.payments.store', $invoiceB), ['method' => 'cash', 'amount' => 1, 'paid_at' => '2026-12-01'])->assertForbidden();

        // booking orang lain tidak bisa dilihat
        $bookingB = Booking::factory()->create(['room_id' => $room->id, 'user_id' => $tenantB->id]);
        $this->actingAs($tenantA)->get(route('booking.show', $bookingB))->assertForbidden();
    }

    /** @test */
    public function validation_and_upload_are_enforced_on_core_flow(): void
    {
        Storage::fake('local');
        $admin = User::factory()->admin()->create();
        $tenant = User::factory()->tenant()->create();
        $room = Room::factory()->create(['building_id' => Building::factory()->create()->id, 'monthly_rent' => 1000000, 'status' => Room::STATUS_OCCUPIED]);
        $resident = Resident::factory()->create(['room_id' => $room->id, 'user_id' => $tenant->id]);
        $invoice = Invoice::factory()->create(['resident_id' => $resident->id, 'total_amount' => 1000000, 'status' => 'unpaid']);

        // booking validasi
        $this->actingAs($tenant)->post(route('booking.store', $room), ['start_date' => 'not-a-date'])->assertSessionHasErrors('start_date');

        // keluhan validasi
        $this->actingAs($tenant)->post(route('tenant.keluhan.store', $room), ['title' => '', 'description' => ''])->assertSessionHasErrors(['title', 'description']);

        // pembayaran validasi + bukti unggahan transfer wajib + tipe + ukuran
        $this->actingAs($tenant)->post(route('tenant.payments.store', $invoice), ['method' => 'transfer', 'amount' => 1000000, 'paid_at' => '2026-12-01', 'sender_name' => 'X'])
            ->assertSessionHasErrors('proof'); // transfer wajib bukti
        $this->actingAs($tenant)->post(route('tenant.payments.store', $invoice), ['method' => 'transfer', 'amount' => 1000000, 'paid_at' => '2026-12-01', 'sender_name' => 'X',
            'proof' => UploadedFile::fake()->create('b.txt', 10, 'text/plain')])->assertSessionHasErrors('proof'); // tipe
        $this->actingAs($tenant)->post(route('tenant.payments.store', $invoice), ['method' => 'transfer', 'amount' => 1000000, 'paid_at' => '2026-12-01', 'sender_name' => 'X',
            'proof' => UploadedFile::fake()->create('b.jpg', 6000, 'image/jpeg')])->assertSessionHasErrors('proof'); // ukuran
        $this->actingAs($tenant)->post(route('tenant.payments.store', $invoice), ['method' => 'transfer', 'amount' => 'abc', 'paid_at' => '2026-12-01', 'sender_name' => 'X', 'proof' => $this->png()])
            ->assertSessionHasErrors('amount'); // nominal

        // KTP registrasi wajib + tipe (registrasi `guest`; logout dulu)
        auth()->logout();
        $this->flushSession();
        $this->post('/register', ['name' => 'X', 'email' => 'x@example.com', 'whatsapp' => '1', 'origin_address' => 'a', 'password' => 'rahasia-kuat-123', 'password_confirmation' => 'rahasia-kuat-123'])
            ->assertSessionHasErrors('id_card');

        // admin verifikasi reject wajib alasan
        $payment = Payment::factory()->create(['invoice_id' => $invoice->id, 'user_id' => $tenant->id, 'status' => 'pending', 'amount' => 1000000]);
        $this->actingAs($admin)->post(route('admin.pembayaran.reject', $payment), ['rejection_reason' => ''])->assertSessionHasErrors('rejection_reason');

        // kamar booking bentrok + non-available
        $this->actingAs($tenant)->post(route('booking.store', $room), ['start_date' => Carbon::today()->addDay()->format('Y-m-d')])->assertSessionHasErrors();
    }

    protected function png(string $name = 'f.png'): UploadedFile
    {
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');

        return UploadedFile::fake()->createWithContent($name, $png);
    }
}
