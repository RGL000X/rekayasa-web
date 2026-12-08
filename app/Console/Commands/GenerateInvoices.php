<?php

namespace App\Console\Commands;

use App\Services\InvoiceService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class GenerateInvoices extends Command
{
    protected $signature = 'kost:generate-invoices {--date= : Tanggal acuan (Y-m-d); default hari ini}';

    protected $description = 'Buat tagihan bulanan eM-Kost untuk penghuni aktif (tidak duplikat).';

    public function handle(InvoiceService $invoices): int
    {
        $asOf = $this->option('date') ? Carbon::parse((string) $this->option('date')) : null;

        $count = $invoices->generateForAllActive($asOf);

        $this->info("Tagihan baru dibuat: {$count}.");

        return self::SUCCESS;
    }
}
