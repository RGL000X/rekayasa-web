<?php

namespace Tests\Feature;

use App\Models\Building;
use App\Models\Facility;
use App\Models\Room;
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
            ->assertSee('Kost Rancang')
            ->assertSee('Lihat Kamar')
            ->assertSee('Daftar')
            ->assertSee('Masuk')
            ->assertSee('Ringkasan kost')
            ->assertSee('Ketentuan sewa')
            ->assertSee('H+5')
            ->assertSee('Beranda')
            ->assertSee('Fasilitas')
            ->assertSee('Lokasi');
    }

    /** @test */
    public function home_shows_empty_state_when_no_rooms(): void
    {
        $this->get('/')->assertOk()->assertSee('Belum ada kamar');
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
        Facility::factory()->create(['name' => 'AC', 'category' => Facility::CATEGORY_ROOM]);
        $room->facilities()->attach(Facility::where('name', 'AC')->first()->id);

        $response = $this->get('/');

        $response->assertOk()
            ->assertSee('Kamar A01')
            ->assertSee('Gedung Demo')
            ->assertSee('Rp 1.200.000')
            ->assertSee('/bulan', false)
            ->assertSee('Tersedia')
            ->assertSee('AC')
            ->assertSee('Ukuran 3x4')
            ->assertSee(url('/kamar/'.$room->id), false);
    }

    /** @test */
    public function facilities_page_is_public(): void
    {
        Facility::factory()->create(['name' => 'WiFi', 'category' => Facility::CATEGORY_SHARED]);
        Facility::factory()->create(['name' => 'Lemari', 'category' => Facility::CATEGORY_ROOM]);

        $this->get('/fasilitas')->assertOk()
            ->assertSee('Fasilitas bersama')->assertSee('WiFi')
            ->assertSee('Fasilitas kamar')->assertSee('Lemari');
    }

    /** @test */
    public function location_page_is_public(): void
    {
        Building::factory()->create(['name' => 'Kost Rancang', 'address' => 'Jalan Contoh 1']);

        $this->get('/lokasi')->assertOk()->assertSee('Lokasi')->assertSee('Jalan Contoh 1')->assertSee('Kontak pemilik');
    }
}
