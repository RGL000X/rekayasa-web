<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class NotifyMonthlyReport extends Command
{
    protected $signature = 'kost:notify-monthly-report {--date= : Tanggal acuan (Y-m-d); default hari ini}';

    protected $description = 'Beri tahu semua admin saat laporan keuangan bulan sebelumnya tersedia.';

    public function handle(NotificationService $notifications): int
    {
        $today = $this->option('date')
            ? Carbon::parse((string) $this->option('date'))->startOfDay()
            : Carbon::today();

        if ($today->day !== 1) {
            $this->info('Notifikasi laporan bulanan hanya dikirim pada tanggal 1.');

            return self::SUCCESS;
        }

        $period = $today->copy()->subMonthNoOverflow()->format('Y-m');
        $periodLabel = Carbon::createFromFormat('Y-m-d', $period.'-01')
            ->locale('id')
            ->translatedFormat('F Y');
        $key = 'report_ready:monthly:'.$period;
        $link = route('admin.laporan.index', ['type' => 'monthly', 'period' => $period]);
        $sent = 0;

        User::query()->where('role', User::ROLE_ADMIN)->each(function (User $admin) use ($notifications, $periodLabel, $key, $link, &$sent): void {
            if ($notifications->alreadySent($admin, $key)) {
                return;
            }

            $notifications->send(
                $admin,
                'report_ready',
                'Laporan bulanan tersedia',
                "Laporan keuangan {$periodLabel} sudah tersedia. Buka laporan untuk mencetak atau mengunduh file Excel.",
                $link,
                $key,
            );
            $sent++;
        });

        $this->info("Notifikasi laporan bulan {$period} dikirim ke {$sent} admin.");

        return self::SUCCESS;
    }
}
