<?php

namespace Tests\Feature;

use App\Models\Building;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Resident;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PaymentConfirmationTest extends TestCase
{
    use RefreshDatabase;

    protected User $tenant;

    protected Invoice $invoice;

    protected function setUp(): void
    {
        parent::setUp();

        $room = Room::factory()->create(['building_id' => Building::factory()->create()->id, 'monthly_rent' => 1000000, 'status' => Room::STATUS_OCCUPIED]);
        $this->tenant = User::factory()->tenant()->create();
        $resident = Resident::factory()->create(['room_id' => $room->id, 'user_id' => $this->tenant->id, 'status' => Resident::STATUS_ACTIVE]);
        $this->invoice = Invoice::factory()->create(['resident_id' => $resident->id, 'total_amount' => 1000000, 'rent_amount' => 1000000, 'status' => Invoice::STATUS_UNPAID]);
    }

    protected function ktpLikeFile(string $name = 'bukti.png'): UploadedFile
    {
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');

        return UploadedFile::fake()->createWithContent($name, $png);
    }

    /** @test */
    public function guests_and_non_tenant_cannot_confirm_payment(): void
    {
        $url = route('tenant.payments.store', $this->invoice);
        $payload = ['method' => 'transfer', 'amount' => 1000000, 'paid_at' => '2026-12-01', 'sender_name' => 'X', 'proof' => $this->ktpLikeFile()];

        $this->post($url, $payload)->assertRedirect(route('login'));                       // guest
        $this->actingAs(User::factory()->prospective()->create())->post($url, $payload)->assertForbidden(); // role
        $this->actingAs(User::factory()->admin()->create())->post($url, $payload)->assertForbidden();       // role tenant only
    }

    /** @test */
    public function payment_form_is_shown_to_owner_with_invoice_detail(): void
    {
        $this->actingAs($this->tenant)->get(route('tenant.payments.create', $this->invoice))
            ->assertOk()->assertSee('Invoice')
            ->assertSee('payment-confirmation-page', false)
            ->assertSee('Ringkasan tagihan')
            ->assertSee('Detail pembayaran')
            ->assertSee('Periode')->assertSee('Tanggal terbit')->assertSee('Jatuh tempo')
            ->assertSee('Rincian sewa')->assertSee('Total')
            ->assertSee('Transfer bank')->assertSee('Tunai kepada pemilik')
            ->assertSee('data-payment-method-form', false)
            ->assertSee('Bukti transfer')->assertSee('menunggu verifikasi');
    }

    /** @test */
    public function payment_form_preserves_cash_choice_and_hides_transfer_fields_after_validation_error(): void
    {
        $url = route('tenant.payments.create', $this->invoice);

        $this->actingAs($this->tenant)
            ->from($url)
            ->post(route('tenant.payments.store', $this->invoice), [
                'method' => 'cash',
                'amount' => 0,
                'paid_at' => now()->format('Y-m-d'),
            ])
            ->assertRedirect($url)
            ->assertSessionHasErrors('amount');

        $response = $this->get($url);
        $response->assertOk()
            ->assertSee('id="method-cash" value="cash"', false)
            ->assertSee('checked required', false);

        $this->assertSame(2, preg_match_all(
            '/data-payment-method-fields="transfer"\s+hidden/',
            $response->getContent(),
        ));
    }

    /** @test */
    public function cannot_access_or_pay_other_users_invoice(): void
    {
        $other = User::factory()->tenant()->create();

        $this->actingAs($other)->get(route('tenant.payments.create', $this->invoice))->assertForbidden();
        $this->actingAs($other)->post(route('tenant.payments.store', $this->invoice), [
            'method' => 'cash', 'amount' => 1000000, 'paid_at' => '2026-12-01',
        ])->assertForbidden();

        $this->assertDatabaseCount('payments', 0);
    }

    /** @test */
    public function transfer_confirmation_creates_pending_payment_with_private_proof(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $response = $this->actingAs($this->tenant)->post(route('tenant.payments.store', $this->invoice), [
            'method' => 'transfer', 'amount' => 1000000, 'paid_at' => '2026-12-01', 'sender_name' => 'Budi',
            'proof' => $this->ktpLikeFile('bukti.png'),
            // field asing tidak disimpan:
            'status' => 'accepted', 'verified_by' => 1, 'invoice_id' => 999, 'user_id' => 999,
        ]);

        $response->assertRedirect(route('tenant.payments'));

        $payment = Payment::firstOrFail();
        $this->assertSame(Payment::STATUS_PENDING, $payment->status);          // menunggu verifikasi, bukan accepted
        $this->assertSame(Payment::METHOD_TRANSFER, $payment->method);
        $this->assertSame($this->invoice->id, $payment->invoice_id);            // bukan 999
        $this->assertSame($this->tenant->id, $payment->user_id);               // pemilik, bukan input
        $this->assertSame('Budi', $payment->sender_name);
        $this->assertSame('1000000.00', $payment->amount);
        $this->assertNull($payment->verified_by);
        // bukti PRIVAT, bukan public
        $this->assertNotNull($payment->proof_path);
        $this->assertStringStartsWith('payment-proofs/', $payment->proof_path);
        Storage::disk('local')->assertExists($payment->proof_path);
        Storage::disk('public')->assertMissing($payment->proof_path);

        // tagihan belum lunas (F.3 verifikasi)
        $this->assertSame(Invoice::STATUS_UNPAID, $this->invoice->fresh()->status);
    }

    /** @test */
    public function transfer_requires_proof_sender_name_and_valid_amount_and_date(): void
    {
        Storage::fake('local');
        $this->actingAs($this->tenant);

        // transfer tanpa bukti + tanpa nama pengirim
        $formUrl = route('tenant.payments.create', $this->invoice);
        $this->from($formUrl)
            ->post(route('tenant.payments.store', $this->invoice), ['method' => 'transfer', 'amount' => 1000000, 'paid_at' => '2026-12-01'])
            ->assertRedirect($formUrl)
            ->assertSessionHasErrors([
                'proof' => 'Unggah bukti transfer. File ini wajib untuk pembayaran melalui transfer.',
                'sender_name' => 'Isi nama yang tercantum sebagai pengirim transfer.',
            ]);

        $this->get($formUrl)
            ->assertOk()
            ->assertSee('Periksa kembali data pembayaran')
            ->assertSee('Bukti transfer:', false)
            ->assertSee('Unggah bukti transfer. File ini wajib untuk pembayaran melalui transfer.')
            ->assertSee('href="#proof"', false);

        // nominal (invalid; tidak membuat pembayaran)
        $this->post(route('tenant.payments.store', $this->invoice), ['method' => 'cash', 'amount' => 0, 'paid_at' => '2026-12-01'])->assertSessionHasErrors('amount');
        $this->post(route('tenant.payments.store', $this->invoice), ['method' => 'cash', 'amount' => 'abc', 'paid_at' => '2026-12-01'])->assertSessionHasErrors('amount');
        // tanggal wajib + tidak boleh masa depan
        $this->post(route('tenant.payments.store', $this->invoice), ['method' => 'cash', 'amount' => 100, 'paid_at' => now()->addDay()->format('Y-m-d')])->assertSessionHasErrors('paid_at');
        // metode tidak valid
        $this->post(route('tenant.payments.store', $this->invoice), ['method' => 'gateway', 'amount' => 100, 'paid_at' => '2026-12-01'])->assertSessionHasErrors('method');

        // tunai tidak wajib bukti (jalankan terakhir; invoice masih belum ada pending)
        $this->post(route('tenant.payments.store', $this->invoice), ['method' => 'cash', 'amount' => 1000000, 'paid_at' => '2026-12-01'])
            ->assertSessionHasNoErrors();
    }

    /** @test */
    public function transfer_proof_validates_file_type_and_size(): void
    {
        Storage::fake('local');
        $this->actingAs($this->tenant);
        $base = ['method' => 'transfer', 'amount' => 1000000, 'paid_at' => '2026-12-01', 'sender_name' => 'Budi'];

        // tipe ditolak
        $this->post(route('tenant.payments.store', $this->invoice), $base + ['proof' => UploadedFile::fake()->create('bukti.txt', 10, 'text/plain')])
            ->assertSessionHasErrors('proof');
        // ukuran > 5MB ditolak
        $this->post(route('tenant.payments.store', $this->invoice), $base + ['proof' => UploadedFile::fake()->create('bukti.jpg', 6000, 'image/jpeg')])
            ->assertSessionHasErrors('proof');
    }

    /** @test */
    public function cannot_confirm_payment_for_paid_invoice_or_create_duplicate_pending(): void
    {
        Storage::fake('local');

        // tagihan lunas (periode berbeda untuk memenuhi unik resident+period_start)
        $paid = Invoice::factory()->create(['resident_id' => $this->invoice->resident_id, 'status' => Invoice::STATUS_PAID, 'total_amount' => 1000000,
            'period_start' => '2026-01-01', 'period_end' => '2026-02-01', 'issue_date' => '2026-01-01', 'due_date' => '2026-01-06']);
        $this->actingAs($this->tenant)->post(route('tenant.payments.store', $paid), ['method' => 'cash', 'amount' => 1000000, 'paid_at' => '2026-12-01'])
            ->assertStatus(422);

        // sudah ada pending → anti duplikat
        Payment::factory()->create(['invoice_id' => $this->invoice->id, 'user_id' => $this->tenant->id, 'status' => Payment::STATUS_PENDING]);
        $this->actingAs($this->tenant)->post(route('tenant.payments.store', $this->invoice), ['method' => 'cash', 'amount' => 1000000, 'paid_at' => '2026-12-01'])
            ->assertStatus(422);
    }
}
