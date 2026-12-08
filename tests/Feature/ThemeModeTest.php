<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Phase 5 — verifikasi Light/Dark + layout konsisten (tanpa browser; markup + no-flash).
 */
class ThemeModeTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function light_dark_theme_markup_and_no_flash_and_toggle_on_public(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('data-bs-theme="light"', $html);          // default + no-flash
        $this->assertStringContainsString("localStorage.getItem('kost-theme')", $html); // no-flash + persist
        $this->assertStringContainsString('data-kost-theme-toggle', $html);         // toggle
        $this->assertStringContainsString('aria-pressed', $html);
        $this->assertStringContainsString('bi-moon-stars', $html);                  // konsisten ikon (bootstrap-icons)
        $this->assertStringContainsString('kost-navbar', $html);                    // navy
    }

    /** @test */
    public function admin_layout_supports_light_dark_and_shared_sidebar(): void
    {
        $admin = User::factory()->admin()->create();
        $html = $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()->getContent();

        $this->assertStringContainsString('data-bs-theme="light"', $html);
        $this->assertStringContainsString('data-kost-theme-toggle', $html);
        $this->assertStringContainsString('kost-sidebar', $html);
        $this->assertStringContainsString('kost-topbar', $html);
        $this->assertStringContainsString('kost-kpi-card', $html);
        $this->assertStringContainsString('offcanvas', $html);       // sidebar mobile
        $this->assertStringContainsString('dropdown', $html);        // user profile
    }

    /** @test */
    public function tenant_layout_supports_light_dark_and_shared_sidebar(): void
    {
        $tenant = User::factory()->tenant()->create();
        $html = $this->actingAs($tenant)->get(route('tenant.dashboard'))->assertOk()->getContent();

        $this->assertStringContainsString('data-bs-theme="light"', $html);
        $this->assertStringContainsString('data-kost-theme-toggle', $html);
        $this->assertStringContainsString('kost-sidebar', $html);
        $this->assertStringContainsString('Pembayaran', $html);
        $this->assertStringContainsString('Riwayat transaksi', $html);
        $this->assertStringContainsString('Keluhan', $html);
        $this->assertStringContainsString('Notifikasi', $html);
    }
}
