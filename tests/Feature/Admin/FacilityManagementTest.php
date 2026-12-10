<?php

namespace Tests\Feature\Admin;

use App\Models\Building;
use App\Models\Facility;
use App\Models\Room;
use App\Models\User;
use Database\Seeders\EmKostDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class FacilityManagementTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function fasilitas_menu_routes_and_management_are_removed(): void
    {
        $admin = User::factory()->admin()->create();

        $this->get('/')->assertOk()->assertDontSee('/fasilitas', false);
        $this->get('/fasilitas')->assertNotFound();

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()
            ->assertDontSee('Fasilitas');

        $this->actingAs($admin)->get('/admin/fasilitas')->assertNotFound();
        $this->actingAs($admin)->post('/admin/fasilitas', [])->assertNotFound();
        $this->actingAs($admin)->get(route('admin.kamar.index'))->assertOk()
            ->assertDontSee('Fasilitas');
    }

    /** @test */
    public function every_room_shows_only_private_kamar_mandi_and_wifi_with_notice(): void
    {
        $building = Building::factory()->create();
        $room = Room::factory()->create(['building_id' => $building->id]);

        $facility = Facility::factory()->create(['name' => 'AC Pribadi']);
        $room->facilities()->attach($facility->id);
        $room->forceFill(['terms' => 'Ketentuan khusus lama'])->save();

        $response = $this->get(route('kamar.show', $room))->assertOk();

        $response->assertSee('Fasilitas kamar')
            ->assertSee('Kamar Mandi Pribadi')
            ->assertSee('WiFi Pribadi')
            ->assertSee('Setiap kamar memiliki kamar mandi dan WiFi sendiri.')
            ->assertSee('Kost tidak menangung listrik, kompor, dan mesin cuci.')
            ->assertSee('Selain ketiga itu, penghuni menyediakan barang keperluan sendiri.')
            ->assertDontSee('AC Pribadi')
            ->assertDontSee('Ketentuan khusus lama');

        $catalog = $this->get(route('kamar.index'))->assertOk();
        $catalog->assertSee('Kamar Mandi Pribadi')->assertSee('WiFi Pribadi')->assertDontSee('AC Pribadi');
    }

    /** @test */
    public function room_form_has_no_facility_picker_and_kamar_mandi_wifi_are_included(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get(route('admin.kamar.create'))->assertOk()
            ->assertDontSee('name="facilities[]"', false)
            ->assertSee('Kamar Mandi Pribadi + WiFi Pribadi')
            ->assertSee('Kost tidak menangung listrik, kompor, dan mesin cuci.')
            ->assertSee('Selain ketiga itu, penghuni menyediakan barang keperluan sendiri.');
    }

    /** @test */
    public function em_kost_demo_has_three_buildings_with_fifteen_rooms_each_and_no_facility_data(): void
    {
        $this->seed(EmKostDemoSeeder::class);

        $this->assertSame(3, Building::query()->count());
        $this->assertTrue(Building::query()->where('name', 'Gedung Kost Rancang 1')->exists());
        $this->assertTrue(Building::query()->where('name', 'Gedung Kost Rancang 2')->exists());
        $this->assertTrue(Building::query()->where('name', 'Gedung Kost Rancang 3')->exists());
        $this->assertSame(45, Room::query()->count());
        $this->assertSame([15, 15, 15], Building::query()->withCount('rooms')->orderBy('name')->pluck('rooms_count')->all());
        $this->assertSame(0, Facility::query()->count());
        $this->assertSame(0, DB::table('facility_room')->count());
    }
}
