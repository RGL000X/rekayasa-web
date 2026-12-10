<?php

namespace Tests\Feature;

use App\Models\Building;
use App\Models\Room;
use Database\Seeders\EmKostDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicPagesTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function home_is_public_and_shows_hero_summary_and_navigation(): void
    {
        $response = $this->get('/');

        $response->assertOk()
            ->assertSee('eM-Kost')
            ->assertSee('Lihat pilihan kamar')
            ->assertSee('Daftar')
            ->assertSee('Masuk')
            ->assertSee('eM-Kost dalam angka')
            ->assertSee('Informasi sewa')
            ->assertSee('Gang Pasansa, Kabupaten Landak, Kalimantan Barat')
            ->assertSee('Pak Logen')
            ->assertSee('Beranda')
            ->assertSee('Setiap kamar dilengkapi kamar mandi pribadi dan Wi-Fi.')
            ->assertSee('Biaya listrik, kompor, dan mesin cuci tidak termasuk dalam biaya sewa.')
            ->assertSee('Lokasi')
            ->assertDontSee('Fasilitas');
    }

    /** @test */
    public function home_shows_empty_state_when_no_rooms(): void
    {
        $this->get('/')->assertOk()->assertSee('Belum ada kamar');
    }

    /** @test */
    public function home_room_catalog_and_location_share_the_site_footer(): void
    {
        foreach (['/', '/kamar', '/lokasi'] as $path) {
            $this->get($path)->assertOk()
                ->assertSee('kost-site-footer', false)
                ->assertSee('Navigasi footer')
                ->assertSee('Gang Pasansa, Kabupaten Landak, Kalimantan Barat')
                ->assertSee(route('kamar.index'), false)
                ->assertSee(route('location'), false);
        }
    }

    /** @test */
    public function demo_seeder_creates_three_buildings_with_fifteen_rooms_each_and_photos(): void
    {
        $this->seed(EmKostDemoSeeder::class);

        $buildings = Building::query()->withCount('rooms')->orderBy('name')->get();

        $this->assertSame([
            'Gedung Kost Rancang 1',
            'Gedung Kost Rancang 2',
            'Gedung Kost Rancang 3',
        ], $buildings->pluck('name')->all());
        $this->assertSame([15, 15, 15], $buildings->pluck('rooms_count')->all());
        $this->assertSame(45, Room::query()->count());
        $this->assertSame(45, Room::query()->whereNotNull('photo')->count());
        $this->assertSame(3, $buildings->whereNotNull('photo')->count());

        $response = $this->get('/')
            ->assertOk()
            ->assertSee('eM-Kost')
            ->assertSee('Pilihan gedung')
            ->assertSee('Gedung Kost Rancang 1')
            ->assertSee('/images/emkost-gedung-1.jpg')
            ->assertSee('Harga murah')
            ->assertSee('Harga menengah')
            ->assertSee('Harga tertinggi')
            ->assertSee('>45</strong>', false)
            ->assertSee(route('kamar.index'), false)
            ->assertSee('/images/emkost-kamar-', false);

        $this->assertSame(3, substr_count($response->getContent(), '<article class="card h-100 home-room-card">'));
    }

    /** @test */
    public function public_home_uses_responsive_sections_and_modern_room_cards(): void
    {
        $building = Building::factory()->create();
        Room::factory()->create([
            'building_id' => $building->id,
            'status' => Room::STATUS_AVAILABLE,
            'size' => '3x4',
        ]);

        $css = file_get_contents(resource_path('css/app.css')) ?: '';

        foreach ([
            '.home-hero {',
            '.home-building-card {',
            '.home-stats-section {',
            '.home-info-card {',
            '.home-room-card {',
            '@media (max-width: 767.98px) {'."\n    .home-hero",
            '@media (max-width: 575.98px) {'."\n    .public-home",
        ] as $style) {
            $this->assertStringContainsString($style, $css, $style);
        }

        $this->get('/')
            ->assertOk()
            ->assertSee('Temukan ruang nyaman', false)
            ->assertSee('home-hero-image-caption', false)
            ->assertSee('Pilihan gedung')
            ->assertSee('home-stat-card', false)
            ->assertSee('home-rental-list', false)
            ->assertSee('home-room-facts', false);
    }

    /** @test */
    public function home_catalog_shows_rooms_from_database_with_local_price(): void
    {
        $building = Building::factory()->create(['name' => 'Gedung Demo', 'address' => 'Jalan Demo 1']);
        $room = Room::factory()->create([
            'building_id' => $building->id,
            'number' => 'A01',
            'status' => Room::STATUS_AVAILABLE,
            'monthly_rent' => 1200000,
            'size' => '3x4',
        ]);
        $response = $this->get('/');

        $response->assertOk()
            ->assertSee('Kamar A01')
            ->assertSee('Gedung Demo')
            ->assertSee('Rp 1.200.000')
            ->assertSee('/bulan', false)
            ->assertSee('Tersedia')
            ->assertSee('Kamar mandi pribadi')
            ->assertSee('Wi-Fi')
            ->assertSee('Ukuran 3x4')
            ->assertSee(url('/kamar/'.$room->id), false);
    }

    /** @test */
    public function fasilitas_page_is_removed(): void
    {
        $this->get('/fasilitas')->assertNotFound();
    }

    /** @test */
    public function location_page_is_public(): void
    {
        Building::factory()->create(['name' => 'Kost Rancang', 'address' => 'Jalan Contoh 1']);

        $this->get('/lokasi')->assertOk()
            ->assertSee('Lokasi')
            ->assertSee('Gang Pasansa, Kabupaten Landak, Kalimantan Barat')
            ->assertSee('Pak Logen')
            ->assertSee('Nomor HP sementara')
            ->assertSee('0895390474447')
            ->assertSee('href="tel:0895390474447"', false)
            ->assertSee('data-bs-target="#adminContactModal"', false)
            ->assertSee('Nomor langsung Pak Logen belum tersedia')
            ->assertSee('Kost Rancang')
            ->assertSee('title="Peta lokasi Kost Rancang di Google Maps"', false)
            ->assertSee('maps?q=Kost+Rancang%400.387712,109.9444979&z=17&output=embed', false)
            ->assertSee('https://maps.app.goo.gl/rsuHSjAnxLrs3Y118', false)
            ->assertSee('Petunjuk arah')
            ->assertSee('public-location-layout', false);
    }

    /** @test */
    public function location_page_has_responsive_map_and_building_cards(): void
    {
        $building = Building::factory()->create(['name' => 'Gedung Kost Rancang 1', 'address' => 'Jalan Contoh 1']);
        Room::factory()->create(['building_id' => $building->id]);
        $css = file_get_contents(resource_path('css/app.css')) ?: '';

        foreach ([
            '.public-location-page {',
            '.public-location-map-card,',
            '.public-location-map iframe {',
            '.public-location-building-card {',
            '@media (max-width: 767.98px) {'."\n    .public-location-layout",
        ] as $style) {
            $this->assertStringContainsString($style, $css, $style);
        }

        $this->get('/lokasi')->assertOk()
            ->assertSee('Gedung kami')
            ->assertSee('Gedung Kost Rancang 1')
            ->assertSee('1 kamar');
    }
}
