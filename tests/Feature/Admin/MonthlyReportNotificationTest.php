<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\DatabaseNotification;
use Tests\TestCase;

class MonthlyReportNotificationTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function sends_previous_month_report_notification_to_every_admin_once(): void
    {
        $admins = User::factory()->count(2)->admin()->create();
        $tenant = User::factory()->tenant()->create();

        $this->artisan('kost:notify-monthly-report', ['--date' => '2026-12-01'])
            ->expectsOutput('Notifikasi laporan bulan 2026-11 dikirim ke 2 admin.')
            ->assertSuccessful();

        foreach ($admins as $admin) {
            $notification = $admin->notifications()->firstOrFail();

            $this->assertSame('report_ready', data_get($notification->data, 'type'));
            $this->assertSame('Laporan bulanan tersedia', data_get($notification->data, 'title'));
            $this->assertSame(
                'Laporan keuangan November 2026 sudah tersedia. Buka laporan untuk mencetak atau mengunduh file Excel.',
                data_get($notification->data, 'message'),
            );
            $this->assertSame(
                route('admin.laporan.index', ['type' => 'monthly', 'period' => '2026-11']),
                data_get($notification->data, 'link'),
            );
            $this->assertSame('report_ready:monthly:2026-11', data_get($notification->data, 'key'));
        }

        $this->assertSame(0, $tenant->notifications()->count());
        $this->assertSame(2, DatabaseNotification::count());

        $this->artisan('kost:notify-monthly-report', ['--date' => '2026-12-01'])
            ->expectsOutput('Notifikasi laporan bulan 2026-11 dikirim ke 0 admin.')
            ->assertSuccessful();

        $this->assertSame(2, DatabaseNotification::count());
    }

    /** @test */
    public function does_not_send_monthly_report_notification_before_the_first_day(): void
    {
        User::factory()->admin()->create();

        $this->artisan('kost:notify-monthly-report', ['--date' => '2026-12-02'])
            ->expectsOutput('Notifikasi laporan bulanan hanya dikirim pada tanggal 1.')
            ->assertSuccessful();

        $this->assertSame(0, DatabaseNotification::count());
    }
}
