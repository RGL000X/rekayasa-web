<?php

namespace Tests\Feature\Admin;

use App\Models\Facility;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FacilityManagementTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create();
    }

    /** @test */
    public function guests_and_non_admins_cannot_manage_facilities(): void
    {
        $this->get(route('admin.fasilitas.index'))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->tenant()->create())->get(route('admin.fasilitas.index'))->assertForbidden();
        $this->actingAs(User::factory()->prospective()->create())->post(route('admin.fasilitas.store'), [])->assertForbidden();
    }

    /** @test */
    public function admin_can_crud_facility(): void
    {
        // create
        $this->actingAs($this->admin)->post(route('admin.fasilitas.store'), [
            'name' => 'WiFi', 'category' => Facility::CATEGORY_SHARED, 'description' => 'Internet', 'icon' => 'wifi',
        ])->assertRedirect(route('admin.fasilitas.index'));

        $facility = Facility::where('name', 'WiFi')->firstOrFail();
        $this->assertSame(Facility::CATEGORY_SHARED, $facility->category);

        // index
        $this->actingAs($this->admin)->get(route('admin.fasilitas.index'))->assertOk()->assertSee('WiFi');

        // edit form + update
        $this->actingAs($this->admin)->get(route('admin.fasilitas.edit', $facility))->assertOk();
        $this->actingAs($this->admin)->put(route('admin.fasilitas.update', $facility), [
            'name' => 'WiFi Cepat', 'category' => Facility::CATEGORY_ROOM,
        ])->assertRedirect(route('admin.fasilitas.index'));
        $this->assertSame('WiFi Cepat', $facility->fresh()->name);

        // delete
        $this->actingAs($this->admin)->delete(route('admin.fasilitas.destroy', $facility))->assertRedirect(route('admin.fasilitas.index'));
        $this->assertDatabaseMissing('facilities', ['id' => $facility->id]);
    }

    /** @test */
    public function facility_validation(): void
    {
        $this->actingAs($this->admin);

        $this->post(route('admin.fasilitas.store'), [])->assertSessionHasErrors(['name', 'category']);
        $this->post(route('admin.fasilitas.store'), ['name' => 'X', 'category' => 'hacked'])->assertSessionHasErrors('category');

        // field asing tidak disimpan
        $this->post(route('admin.fasilitas.store'), ['name' => 'AC', 'category' => 'room', 'id' => 999, 'role' => 'admin'])
            ->assertSessionHasNoErrors();
        $this->assertNotSame(999, Facility::where('name', 'AC')->first()->id);
    }
}
