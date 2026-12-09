<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Services\NotificationService;
use App\Services\ReportExcelService;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ReportController extends Controller
{
    public function __construct(protected ReportService $reports, protected NotificationService $notifications, protected ReportExcelService $excel) {}

    /** Laporan keuangan perminggu/perbulan/per 6 bulan/pertahun; akses admin/pemilik. */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Payment::class);

        [$type, $period, $report] = $this->selectedReport($request);

        // Should KF-11: notifikasi "laporan tersedia" ke admin (in-app; tidak duplikat sederhana).
        if ($request->boolean('notify')) {
            $this->notifications->send(auth()->user(), 'report_ready', 'Laporan tersedia',
                "Laporan keuangan {$report['period_label']} {$period} tersedia.", route('admin.laporan.index', ['type' => $type, 'period' => $period]), 'report_ready:'.$type.':'.$period);
        }

        return view('admin.reports.index', ['report' => $report]);
    }

    /** Buat file Excel berisi `Sudah Dibayar` + `Belum Dibayar` + `Ringkasan`. */
    public function export(Request $request): BinaryFileResponse
    {
        $this->authorize('viewAny', Payment::class);

        [$type, $period, $report] = $this->selectedReport($request);
        $path = $this->excel->create($report);
        $filename = 'laporan-keuangan-'.$type.'-'.$period.'.xlsx';

        return response()->download($path, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'max-age=0, no-cache, must-revalidate, proxy-revalidate',
        ])->deleteFileAfterSend(true);
    }

    /** @return array{0: string, 1: string, 2: array<string, mixed>} */
    protected function selectedReport(Request $request): array
    {
        $type = $request->query('type', $request->query('period_type', ReportService::TYPE_MONTHLY));
        $type = $this->reports->normalizeType(is_string($type) ? $type : ReportService::TYPE_MONTHLY);
        $period = $this->reports->normalizePeriod($type, $request->query('period'));
        $report = $this->reports->forPeriod($type, $period);

        return [$type, $period, $report];
    }
}
