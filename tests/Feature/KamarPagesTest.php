<?php

namespace Tests\Feature;

use App\Models\Building;
use App\Models\Room;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KamarPagesTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function catalog_is_public_and_lists_rooms_with_local_price_and_status(): void
    {
        $building = Building::factory()->create(['name' => 'Gedung Demo']);
        Room::factory()->create([
            'building_id' => $building->id, 'number' => 'A01',
            'status' => Room::STATUS_AVAILABLE, 'monthly_rent' => 1000000, 'size' => '3x4',
        ]);

        $this->get('/kamar')->assertOk()
            ->assertSee('Temukan kamar yang tepat')
            ->assertSee('Kamar A01')
            ->assertSee('Tersedia')
            ->assertSee('Rp 1.000.000')
            ->assertSee('Ukuran 3x4')
            ->assertSee('Gedung Demo');

        $this->assertStringContainsString('public-rooms-header', $this->get('/kamar')->getContent());
    }

    /** @test */
    public function catalog_uses_modern_room_cards_and_responsive_pagination(): void
    {
        $building = Building::factory()->create(['name' => 'Gedung Modern']);
        Room::factory()->create([
            'building_id' => $building->id,
            'number' => 'M01',
            'status' => Room::STATUS_AVAILABLE,
            'monthly_rent' => 1350000,
            'size' => '3x4',
        ]);

        $response = $this->get('/kamar')->assertOk()
            ->assertSee('public-rooms-results', false)
            ->assertSee('public-room-card', false)
            ->assertSee('public-room-facts', false)
            ->assertSee('Harga sewa')
            ->assertSee('Kamar mandi pribadi')
            ->assertSee('Wi-Fi pribadi');

        $css = file_get_contents(resource_path('css/app.css')) ?: '';
        $this->assertStringContainsString('.public-rooms-page,', $css);
        $this->assertStringContainsString('.public-room-card {', $css);
        $this->assertStringContainsString('@media (max-width: 575.98px)', $css);
        $this->assertSame(1, substr_count($response->getContent(), '<article class="card h-100 public-room-card">'));
    }

    /** @test */
    public function catalog_shows_empty_state_when_no_rooms(): void
    {
        $this->get('/kamar')->assertOk()->assertSee('Belum ada kamar');
    }

    /** @test */
    public function catalog_paginates_rooms_ten_per_page_with_page_controls(): void
    {
        $building = Building::factory()->create(['name' => 'Gedung Paginasi']);

        foreach (range(1, 12) as $number) {
            Room::factory()->create([
                'building_id' => $building->id,
                'number' => sprintf('A%02d', $number),
                'status' => Room::STATUS_AVAILABLE,
            ]);
        }

        $firstPage = $this->get('/kamar')->assertOk();
        $firstPage->assertSee('Menampilkan 1–10 dari 12 kamar')
            ->assertSee('Kamar A01')
            ->assertSee('Kamar A10')
            ->assertDontSee('Kamar A11')
            ->assertSee('Halaman berikutnya')
            ->assertSee('/kamar?page=2', false);
        $this->assertSame(10, substr_count($firstPage->getContent(), 'Lihat detail'));

        $secondPage = $this->get('/kamar?page=2')->assertOk();
        $secondPage->assertSee('Menampilkan 11–12 dari 12 kamar')
            ->assertSee('Kamar A11')
            ->assertSee('Kamar A12')
            ->assertDontSee('Kamar A01')
            ->assertDontSee('Halaman berikutnya');
        $this->assertSame(2, substr_count($secondPage->getContent(), 'Lihat detail'));
    }

    /** @test */
    public function room_detail_is_public_with_summary_facilities_location_and_cta(): void
    {
        $building = Building::factory()->create(['name' => 'Kost Rancang', 'address' => 'Jalan Contoh 1']);
        $room = Room::factory()->create([
            'building_id' => $building->id, 'number' => 'B02', 'monthly_rent' => 1500000,
            'status' => Room::STATUS_AVAILABLE, 'available_at' => '2026-12-15', 'description' => 'Kamar nyaman.',
        ]);
        $response = $this->get(route('kamar.show', $room));

        $response->assertOk()
            ->assertSee('Kamar B02')
            ->assertSee('Kembali')
            ->assertSee('Harga sewa')
            ->assertSee('Rp 1.500.000')
            ->assertSee('Sewa kamar saja')   // tanpa iuran air (A.2)
            ->assertSee('Total')
            ->assertSee('Tanggal tersedia')
            ->assertSee('15/12/2026')
            ->assertSee('Ajukan Pemesanan')
            ->assertSee('Hubungi Pemilik')
            ->assertSee('data-bs-target="#adminContactModal"', false)
            ->assertSee('https://wa.me/62895390474447')
            ->assertSee('QR WhatsApp')
            ->assertSee('Ketentuan')
            ->assertSee('Tentang kamar ini')->assertSee('Kamar nyaman.')
            ->assertSee('Fasilitas kamar')->assertSee('Kamar mandi pribadi')->assertSee('Wi-Fi pribadi')
            ->assertSee('Listrik, kompor, dan mesin cuci tidak termasuk')
            ->assertSee('Lokasi')->assertSee('Jalan Contoh 1');
    }

    /** @test */
    public function room_detail_has_modern_price_summary_facilities_and_responsive_layout(): void
    {
        $building = Building::factory()->create(['name' => 'Gedung Rapi', 'address' => 'Jalan Rapi 10']);
        $room = Room::factory()->create([
            'building_id' => $building->id,
            'number' => 'R01',
            'status' => Room::STATUS_AVAILABLE,
            'monthly_rent' => 1500000,
            'available_at' => '2026-12-15',
            'description' => 'Kamar yang terang dan nyaman.',
        ]);

        $response = $this->get(route('kamar.show', $room))->assertOk()
            ->assertSee('public-room-detail-hero', false)
            ->assertSee('booking-detail-hero', false)
            ->assertSee('public-room-detail-main', false)
            ->assertSee('public-room-booking-card', false)
            ->assertSee('Rp 1.500.000')
            ->assertSee('Tanggal tersedia')
            ->assertSee('Fasilitas kamar')
            ->assertSee('Tentang kamar ini')
            ->assertSee('Ketentuan sewa')
            ->assertSee('Ajukan Pemesanan')
            ->assertSee('Hubungi Pemilik');

        $this->assertStringContainsString('grid-template-columns: minmax(0, 1.35fr)', file_get_contents(resource_path('css/app.css')) ?: '');
        $this->assertStringContainsString('.public-room-booking-card { position: static;', file_get_contents(resource_path('css/app.css')) ?: '');
    }

    /** @test */
    public function room_detail_returns_404_for_missing_room(): void
    {
        $this->get('/kamar/99999')->assertNotFound();
    }
}
