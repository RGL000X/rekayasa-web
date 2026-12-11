<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\NotificationService;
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
        $this->assertStringContainsString('kost-navbar', $html);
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
        $this->assertStringContainsString('Pencarian cepat', $html);
        $this->assertStringContainsString('globalSearchModal', $html);
        $this->assertStringContainsString('Cari halaman atau fitur', $html);
        $this->assertStringContainsString('data-notification-toggle', $html);
        $this->assertStringContainsString('kost-notification-count', $html);
        $this->assertStringContainsString('offcanvas', $html);       // sidebar mobile
        $this->assertStringContainsString('aria-label="Buka menu admin"', $html);
        $this->assertStringContainsString('d-none d-lg-block', $html); // desktop sidebar; mobile uses offcanvas
        $this->assertStringContainsString('Prioritas', $html);
        $this->assertStringContainsString('Pengelolaan', $html);
        $this->assertStringContainsString('Laporan &amp; pembaruan', $html);
        $this->assertStringContainsString('Laporan Keuangan', $html);
        $this->assertStringContainsString('Kamar', $html);
        $this->assertStringContainsString('Penghuni', $html);
        $this->assertStringContainsString('Keluhan', $html);
        $this->assertStringNotContainsString('Manajemen Kamar', $html);
        $this->assertStringNotContainsString('Data Penyewa', $html);
        $this->assertStringNotContainsString('Pengaduan', $html);
        $this->assertStringContainsString('<aside class="col-lg-3 col-xl-2 d-none d-lg-block">', $html);
        $this->assertStringContainsString('aria-current="page"', $html);
        $this->assertStringContainsString('href="http://localhost/admin/invoices"', $html);
        $this->assertStringContainsString('dropdown', $html);        // user profile

        $sidebarStart = strpos($html, '<nav class="kost-sidebar" aria-label="Navigasi admin">');
        $this->assertNotFalse($sidebarStart);
        $sidebarEnd = strpos($html, '</nav>', $sidebarStart);
        $this->assertNotFalse($sidebarEnd);
        $sidebarHtml = substr($html, $sidebarStart, $sidebarEnd - $sidebarStart);
        $lastPosition = -1;

        foreach (['Dashboard', 'Pemesanan', 'Pembayaran', 'Kamar', 'Penghuni', 'Tagihan', 'Keluhan', 'Laporan Keuangan', 'Notifikasi'] as $label) {
            $position = strpos($sidebarHtml, $label);
            $this->assertNotFalse($position, "Admin sidebar should contain {$label}.");
            $this->assertTrue($position > $lastPosition, "Admin sidebar should prioritize {$label} in order.");
            $lastPosition = $position;
        }

        $css = file_get_contents(resource_path('css/app.css')) ?: '';
        $this->assertStringContainsString('--kost-navy: #144272;', $css);
        $this->assertStringContainsString('--kost-navy: #4f8fd1;', $css);
        $this->assertStringContainsString('--kost-select-chevron:', $css);
        $this->assertStringContainsString('.kost-select-listbox', $css);
        $this->assertStringContainsString('.kost-select-option.is-active', $css);
        $this->assertStringContainsString('.form-select option', $css);
        $this->assertStringContainsString('.dropdown-menu .dropdown-item', $css);
        $this->assertStringContainsString('.dropdown-menu .dropdown-divider', $css);
        $this->assertStringContainsString('.flatpickr-calendar', $css);
        $this->assertStringContainsString('.flatpickr-monthSelect-month.selected', $css);
        $this->assertStringContainsString('width: 20rem;', substr($css, strpos($css, '.flatpickr-calendar {'), 300));
        $this->assertStringContainsString('min-height: 2.8rem;', substr($css, strpos($css, '.flatpickr-calendar .flatpickr-monthSelect-month {'), 350));
        $this->assertStringContainsString('prefers-reduced-motion: reduce', $css);
        $this->assertStringContainsString('transition: color 0.16s ease, background-color 0.16s ease', $css);
        $this->assertStringContainsString('grid-template-columns: repeat(4, minmax(0, 1fr));', $css);
        $this->assertStringContainsString('width: 100%;', substr($css, strpos($css, '.flatpickr-calendar .flatpickr-monthSelect-month {'), 300));
        $this->assertStringContainsString('.date-picker-input', $css);
        $this->assertStringContainsString('.date-picker-trigger', $css);
        $this->assertStringContainsString('inline-size: 100%;', substr($css, strpos($css, '.date-picker-trigger {'), 100));
        $this->assertStringContainsString('.report-month-picker { width: min(20rem, 100%);', $css);
        $this->assertStringContainsString('.kost-period-calendar {'."\n".'    width: 20rem;'."\n".'    max-width: calc(100vw - 1rem);', $css);
        $this->assertStringContainsString('.report-month-picker [data-kost-month-picker] { display: none !important; }', $css);
        $this->assertStringContainsString('.kost-period-calendar .flatpickr-months', $css);
        $this->assertStringContainsString('grid-template-columns: repeat(4, minmax(0, 1fr));', substr($css, strpos($css, '.kost-period-calendar .flatpickr-monthSelect-months {'), 160));

        $javascript = file_get_contents(resource_path('js/custom-selects.js')) ?: '';
        $this->assertStringContainsString("setAttribute('role', 'listbox')", $javascript);
        $this->assertStringContainsString("new Event('change', { bubbles: true })", $javascript);
        $this->assertStringContainsString("event.key === 'ArrowDown'", $javascript);
        $this->assertStringContainsString("event.key === 'Escape'", $javascript);
        $this->assertStringContainsString("import './custom-selects';", file_get_contents(resource_path('js/app.js')) ?: '');

        $dateJavascript = file_get_contents(resource_path('js/custom-date-inputs.js')) ?: '';
        $this->assertStringContainsString("import { Indonesian } from 'flatpickr/dist/l10n/id.js';", $dateJavascript);
        $this->assertStringContainsString("dateFormat: 'Y-m-d'", $dateJavascript);
        $this->assertStringContainsString("dateFormat: 'Y-m'", $dateJavascript);
        $this->assertStringContainsString("dateFormat: 'Y-\\\\WW'", $dateJavascript);
        $this->assertStringContainsString('animate: true', $dateJavascript);
        $this->assertStringContainsString('input[type="week"]', $dateJavascript);
        $this->assertStringContainsString('data-kost-month-picker-trigger', $dateJavascript);
        $this->assertStringContainsString('positionElement: trigger', $dateJavascript);
        $this->assertStringContainsString('input.required = false', $dateJavascript);
        $this->assertStringContainsString('Pilih Periode', $dateJavascript);
        $this->assertStringContainsString("month: 'short'", $dateJavascript);
        $this->assertStringContainsString('shorthand: true', $dateJavascript);
        $this->assertStringContainsString('onChange: (_dates, value) =>', $dateJavascript);
        $this->assertStringContainsString('renderValue(value);', $dateJavascript);
        $this->assertStringNotContainsString('data-kost-month-picker-apply', $dateJavascript);
        $this->assertStringNotContainsString('closeOnSelect: false', $dateJavascript);
        $this->assertStringContainsString("import './custom-date-inputs';", file_get_contents(resource_path('js/app.js')) ?: '');
    }

    /** @test */
    public function tenant_layout_supports_light_dark_and_shared_sidebar(): void
    {
        $tenant = User::factory()->tenant()->create();
        $html = $this->actingAs($tenant)->get(route('tenant.dashboard'))->assertOk()->getContent();

        $this->assertStringContainsString('data-bs-theme="light"', $html);
        $this->assertStringContainsString('data-kost-theme-toggle', $html);
        $this->assertStringContainsString('kost-sidebar', $html);
        $this->assertStringContainsString('Penghuni', $html);
        $this->assertStringContainsString('Pembayaran', $html);
        $this->assertStringContainsString('Riwayat transaksi', $html);
        $this->assertStringContainsString('Keluhan', $html);
        $this->assertStringContainsString('Notifikasi', $html);
        $this->assertStringContainsString('Situs', $html);
        $this->assertStringContainsString('Beranda', $html);
        $this->assertStringContainsString('Hubungi Admin', $html);
        $this->assertStringContainsString('href="tel:+62895390474447"', $html);
        $this->assertStringContainsString('href="https://wa.me/62895390474447"', $html);
        $this->assertStringContainsString('data-admin-contact-qr="https://wa.me/62895390474447"', $html);
        $this->assertStringNotContainsString('href="'.route('kamar.index').'"', $html);
        $this->assertStringContainsString('aria-label="Buka menu penghuni"', $html);
        $this->assertStringContainsString('aria-current="page"', $html);
        $this->assertStringContainsString('Pencarian cepat', $html);
        $this->assertStringContainsString('data-notification-toggle', $html);
    }

    /** @test */
    public function prospective_layout_uses_the_shared_responsive_theme(): void
    {
        $prospective = User::factory()->prospective()->create();
        $html = $this->actingAs($prospective)->get(route('prospective.dashboard'))->assertOk()->getContent();

        $this->assertStringContainsString('data-bs-theme="light"', $html);
        $this->assertStringContainsString('data-kost-theme-toggle', $html);
        $this->assertStringContainsString('kost-navbar', $html);
        $this->assertStringContainsString('navbar-toggler', $html);
        $this->assertStringContainsString('data-bs-toggle="collapse"', $html);
        $this->assertStringContainsString('kost-navbar-menu', $html);
        $this->assertStringContainsString('kost-navbar-mobile-notification', $html);
        $this->assertStringContainsString('kost-navbar-mobile-notification-link', $html);
        $this->assertStringContainsString('Beranda', $html);
        $this->assertStringContainsString('Calon penghuni', $html);
        $this->assertStringContainsString('Notifikasi', $html);
        $this->assertStringContainsString('Hubungi Admin', $html);
        $this->assertStringContainsString('href="tel:+62895390474447"', $html);
        $this->assertStringContainsString('href="https://wa.me/62895390474447"', $html);
        $this->assertStringContainsString('data-admin-contact-qr="https://wa.me/62895390474447"', $html);
        $this->assertStringContainsString('href="'.route('kamar.index').'"', $html);
        $this->assertStringContainsString('Lihat pilihan kamar', $this->get('/')->assertOk()->getContent());

        $menuStart = strpos($html, '<ul class="navbar-nav me-auto mb-2 mb-lg-0 kost-navbar-links">');
        $this->assertNotFalse($menuStart);
        $menuEnd = strpos($html, '</ul>', $menuStart);
        $this->assertNotFalse($menuEnd);
        $menuHtml = substr($html, $menuStart, $menuEnd - $menuStart);
        $lastPosition = -1;

        foreach ([
            'Calon penghuni',
            'href="'.route('kamar.index').'"',
            'kost-navbar-mobile-notification-link',
            'Hubungi Admin',
            'Jelajahi',
            'href="'.route('home').'"',
            'href="'.route('location').'"',
        ] as $menuItem) {
            $position = strpos($menuHtml, $menuItem);
            $this->assertNotFalse($position, "Prospective navigation should contain {$menuItem}.");
            $this->assertTrue($position > $lastPosition, "Prospective navigation should prioritize {$menuItem} in order.");
            $lastPosition = $position;
        }
    }

    /** @test */
    public function authenticated_roles_have_a_mobile_notification_shortcut_on_public_pages(): void
    {
        $users = [
            User::factory()->prospective()->create(),
            User::factory()->tenant()->create(),
            User::factory()->admin()->create(),
        ];

        foreach ($users as $user) {
            app(NotificationService::class)->send($user, 'test', 'Notifikasi baru', 'Pesan tes.');

            $html = $this->actingAs($user)->get(route('home'))->assertOk()->getContent();

            $this->assertStringContainsString(
                '<a class="btn kost-navbar-mobile-notification d-lg-none" href="'.route('notifications.index').'"',
                $html
            );
            $this->assertStringContainsString('<span class="badge rounded-pill bg-danger">1</span>', $html);
        }
    }

    /** @test */
    public function flash_messages_are_visible_and_dismissible_for_all_dashboard_roles(): void
    {
        $pages = [
            [User::factory()->admin()->create(), route('admin.dashboard')],
            [User::factory()->tenant()->create(), route('tenant.dashboard')],
            [User::factory()->prospective()->create(), route('prospective.dashboard')],
        ];

        foreach ($pages as [$user, $url]) {
            $html = $this->actingAs($user)
                ->withSession(['status' => 'Aksi berhasil.', 'status_type' => 'success'])
                ->get($url)
                ->assertOk()
                ->getContent();

            $this->assertStringContainsString('alert kost-flash-alert is-success', $html);
            $this->assertStringContainsString('role="status"', $html);
            $this->assertStringContainsString('data-bs-dismiss="alert"', $html);
            $this->assertStringContainsString('Aksi berhasil.', $html);
        }
    }
}
