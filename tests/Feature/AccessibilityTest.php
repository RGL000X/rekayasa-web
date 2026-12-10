<?php

namespace Tests\Feature;

use App\Models\Building;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Resident;
use App\Models\Room;
use App\Models\User;
use App\Support\StatusLabels;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

/**
 * I.3 — responsivitas & aksesibilitas (tanpa tooling JS/a11y; verifikasi markup + Bootstrap).
 */
class AccessibilityTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function layout_has_lang_viewport_and_responsive_navbar(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('<html lang="id"', $html);
        $this->assertStringContainsString('name="viewport"', $html);
        // navbar collapsible mobile + aksesibel
        $this->assertStringContainsString('navbar-toggler', $html);
        $this->assertStringContainsString('aria-expanded', $html);
        $this->assertStringContainsString('aria-controls', $html);
        $this->assertStringContainsString('aria-label', $html);
        // tidak ada pemicu klik via div
        $this->assertStringNotContainsString('<div onclick', $html);
    }

    /** @test */
    public function forms_have_labels_csrf_and_clear_validation_errors(): void
    {
        $html = $this->get('/login')->assertOk()->getContent();
        $this->assertStringContainsString('name="_token"', $html); // CSRF
        $this->assertMatchesRegularExpression('/<label[^>]*for=/', $html);
        $this->assertStringContainsString('form-label', $html);

        $html = $this->get('/register')->assertOk()->getContent();
        $this->assertStringContainsString('name="_token"', $html);
        $this->assertStringContainsString('form-label', $html);
        $this->assertStringContainsString('form-text', $html);        // helper text
        // tombol submit + link, bukan div clickable
        $this->assertStringContainsString('<button type="submit"', $html);
    }

    /** @test */
    public function lists_are_responsive_and_status_not_only_color(): void
    {
        $admin = User::factory()->admin()->create();
        $room = Room::factory()->create(['building_id' => Building::factory()->create()->id, 'status' => Room::STATUS_AVAILABLE]);

        $html = $this->actingAs($admin)->get(route('admin.kamar.index'))->assertOk()->getContent();
        $this->assertStringContainsString('data-dynamic-list', $html); // daftar responsif + filter
        $this->assertStringContainsString('admin-data-table', $html);
        $this->assertStringContainsString('admin-data-table-wrap', $html);
        $this->assertStringNotContainsString('table-responsive', $html);
        // status ada teks, tidak hanya warna badge
        $this->assertStringContainsString('badge', $html);
        $this->assertStringContainsString(StatusLabels::room($room->status), $html);

        // halaman publik katalog
        $html = $this->get('/kamar')->assertOk()->getContent();
        $this->assertStringContainsString('badge', $html);
    }

    /** @test */
    public function payment_reject_has_accessible_required_reason_and_confirmation(): void
    {
        $admin = User::factory()->admin()->create();
        $room = Room::factory()->create(['building_id' => Building::factory()->create()->id]);
        $resident = Resident::factory()->create(['room_id' => $room->id, 'user_id' => User::factory()->tenant()->create()->id]);
        $invoice = Invoice::factory()->create(['resident_id' => $resident->id, 'status' => 'unpaid', 'total_amount' => 1000000]);
        Payment::factory()->create(['invoice_id' => $invoice->id, 'user_id' => $resident->user_id, 'status' => 'pending', 'amount' => 1000000]);

        $html = $this->actingAs($admin)->get(route('admin.pembayaran.index'))->assertOk()->getContent();

        // alasan penolakan wajib + label + aria (tidak lagi hidden-only + JS prompt)
        $this->assertStringContainsString('name="rejection_reason"', $html);
        $this->assertStringContainsString('required', $html);
        $this->assertStringContainsString('Alasan penolakan (wajib)', $html);
        $this->assertStringContainsString('aria-label="Alasan penolakan (wajib)"', $html);
        $this->assertStringNotContainsString('prompt(', $html); // tidak memakai JS prompt
        $this->assertStringContainsString('data-confirm="Tolak pembayaran ini?"', $html); // konfirmasi aksi penting
        $this->assertStringContainsString('id="confirmModal"', $html);
        $this->assertStringContainsString('id="confirmModalMessage"', $html);
        $this->assertStringContainsString('id="confirmModalSubmit"', $html);
        $this->assertStringContainsString('kost-confirm-modal', $html);
        $this->assertStringContainsString('kost-modal-icon-warning', $html);
        $this->assertStringNotContainsString('onsubmit="return confirm', $html);
    }

    /** @test */
    public function error_messages_are_announced(): void
    {
        // validasi error → `invalid-feedback` + `is-invalid` saat ada errors; halaman tetap 200
        $bag = (new ViewErrorBag)
            ->put('default', new MessageBag(['name' => ['Nama lengkap wajib diisi.']]));

        $html = $this->withSession(['errors' => $bag])
            ->get('/register')
            ->assertOk()
            ->getContent();
        // setelah submit invalid + redirect back, session errors tampil; `invalid-feedback` + `is-invalid`
        $this->assertStringContainsString('form-label', $html);
        $this->assertStringContainsString('invalid-feedback', $html);
        $this->assertStringContainsString('is-invalid', $html);
    }

    /** @test */
    public function responsive_grid_and_table_classes_used(): void
    {
        $admin = User::factory()->admin()->create();
        $html = $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()->getContent();

        // grid responsif + sidebar + offcanvas-ready mobile
        $this->assertStringContainsString('col-12', $html);
        $this->assertStringContainsString('col-lg-', $html);
        $this->assertMatchesRegularExpression('/col-(md|lg|xl)/', $html);
    }
}
