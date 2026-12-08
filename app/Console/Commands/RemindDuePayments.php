<?php

namespace App\Console\Commands;

use App\Models\Invoice;
use App\Models\Payment;
use App\Services\NotificationService;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;

class RemindDuePayments extends Command
{
    protected $signature = 'kost:remind-due-payments {--date= : Tanggal acuan (Y-m-d); default hari ini}';

    protected $description = 'Kirim pengingat jatuh tempo in-app (H-3, H-1, terlambat) untuk tagihan belum lunas; tidak duplikat.';

    public function handle(NotificationService $notifications): int
    {
        $today = $this->option('date') ? Carbon::parse((string) $this->option('date'))->startOfDay() : Carbon::today();

        $h3 = $today->copy()->addDays(3)->format('Y-m-d');
        $h1 = $today->copy()->addDay()->format('Y-m-d');
        $todayStr = $today->format('Y-m-d');

        $sent = 0;

        // Pengingat H-3 (3 hari sebelum jatuh tempo)
        $sent += $this->remind($notifications, $h3, 'reminder_h3', 'Tagihan jatuh tempo H-3', fn (Invoice $i) => "Tagihan kamar {$i->resident?->room?->number} jatuh tempo 3 hari lagi ({$i->due_date->format('d/m/Y')}).", $todayStr);

        // Pengingat H-1 (1 hari sebelum jatuh tempo)
        $sent += $this->remind($notifications, $h1, 'reminder_h1', 'Tagihan jatuh tempo H-1', fn (Invoice $i) => "Tagihan kamar {$i->resident?->room?->number} jatuh tempo besok ({$i->due_date->format('d/m/Y')}).", $todayStr);

        // Overdue (terlambat: jatuh tempo sudah lewat, belum lunas); tidak ada denda.
        $sent += $this->remindOverdue($notifications, $today, $todayStr);

        $this->info("Pengingat jatuh tempo dikirim: {$sent}.");

        return self::SUCCESS;
    }

    protected function remind(NotificationService $notifications, string $dueDate, string $type, string $title, callable $message, string $todayStr): int
    {
        $count = 0;

        $this->unpaidInvoicesDueOn($dueDate)->each(function (Invoice $invoice) use ($notifications, $type, $title, $message, &$count) {
            $user = $invoice->resident?->user;
            if (! $user) {
                return;
            }

            // anti duplikat
            $key = "{$type}:invoice:{$invoice->id}";
            if ($notifications->alreadySent($user, $key)) {
                return;
            }

            $notifications->send($user, $type, $title, $message($invoice), route('tenant.payments'), $key);
            $count++;
        });

        return $count;
    }

    protected function remindOverdue(NotificationService $notifications, Carbon $today, string $todayStr): int
    {
        $count = 0;

        Invoice::query()->with(['resident.user', 'resident.room'])
            ->where('status', Invoice::STATUS_UNPAID)
            ->whereDate('due_date', '<', $todayStr)
            ->each(function (Invoice $invoice) use ($notifications, &$count, $todayStr) {
                $user = $invoice->resident?->user;
                if (! $user) {
                    return;
                }

                // anti duplikat per hari (tidak spam tiap run; sekali per hari per invoice)
                $key = 'overdue:invoice:'.$invoice->id.':'.$todayStr;
                if ($notifications->alreadySent($user, $key)) {
                    return;
                }

                $notifications->send($user, 'overdue', 'Tagihan terlambat',
                    "Tagihan kamar {$invoice->resident?->room?->number} terlambat (jatuh tempo {$invoice->due_date->format('d/m/Y')}). Tidak ada denda otomatis; segera bayar.",
                    route('tenant.payments'), $key);
                $count++;
            });

        return $count;
    }

    protected function unpaidInvoicesDueOn(string $dueDate): Collection
    {
        // belum lunas + tidak ada pembayaran pending menunggu verifikasi
        return Invoice::query()->with(['resident.user', 'resident.room'])
            ->where('status', Invoice::STATUS_UNPAID)
            ->whereDate('due_date', $dueDate)
            ->whereDoesntHave('payments', fn ($q) => $q->where('status', Payment::STATUS_PENDING))
            ->get();
    }
}
