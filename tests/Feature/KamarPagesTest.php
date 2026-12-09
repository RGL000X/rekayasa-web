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
            ->assertSee('Daftar kamar')
            ->assertSee('Kamar A01')
            ->assertSee('Tersedia')
            ->assertSee('Rp 1.000.000')
            ->assertSee('Ukuran 3x4')
            ->assertSee('Gedung Demo');
    }

    /** @test */
    public function catalog_shows_empty_state_when_no_rooms(): void
    {
        $this->get('/kamar')->assertOk()->assertSee('Belum ada kamar');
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
            ->assertSee('Ketentuan')
            ->assertSee('Deskripsi')->assertSee('Kamar nyaman.')
            ->assertSee('Fasilitas kamar')->assertSee('Kamar Mandi Pribadi')->assertSee('WiFi Pribadi')
            ->assertSee('Kost tidak menangung listrik, kompor, dan mesin cuci.')
            ->assertSee('Lokasi')->assertSee('Jalan Contoh 1');
    }

    /** @test */
    public function room_detail_returns_404_for_missing_room(): void
    {
        $this->get('/kamar/99999')->assertNotFound();
    }
}
