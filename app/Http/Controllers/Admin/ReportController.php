<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Services\NotificationService;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function __construct(protected ReportService $reports, protected NotificationService $notifications) {}

    /** Laporan keuangan bulanan; filter periode/bulan; akses admin/pemilik. */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Payment::class);

        $period = $request->query('period');
        // validasi periode YYYY-MM; default bulan berjalan
        if (! is_string($period) || ! preg_match('/^\d{4}-\d{2}$/', $period)) {
            $period = Carbon::today()->format('Y-m');
        }

        $report = $this->reports->monthly($period);

        // Should KF-11: notifikasi "laporan tersedia" ke admin (in-app; tidak duplikat sederhana).
        if ($request->boolean('notify')) {
            $this->notifications->send(auth()->user(), 'report_ready', 'Laporan tersedia',
                "Laporan keuangan {$period} tersedia.", route('admin.laporan.index', ['period' => $period]), 'report_ready:'.$period);
        }

        return view('admin.reports.index', ['report' => $report]);
    }
}
