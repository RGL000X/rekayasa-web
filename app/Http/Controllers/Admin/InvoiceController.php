<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Services\InvoiceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class InvoiceController extends Controller
{
    public function __construct(protected InvoiceService $invoices) {}

    public function index(): View
    {
        $this->authorize('viewAny', Invoice::class);

        return view('admin.invoices.index', [
            'invoices' => Invoice::query()->with('resident.user', 'resident.room')->latest('period_start')->latest()->get(),
        ]);
    }

    /** Generate tagihan bulanan sekarang (tidak duplikat); sama dengan `kost:generate-invoices`. */
    public function generate(): RedirectResponse
    {
        $this->authorize('create', Invoice::class);

        $count = $this->invoices->generateForAllActive(Carbon::today());

        return redirect()->route('admin.invoices.index')->with('status', "Tagihan baru dibuat: {$count}.");
    }
}
