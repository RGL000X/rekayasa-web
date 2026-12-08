<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('resident_id')->constrained('residents')->restrictOnDelete();
            // Siklus tagihan bulanan mengikuti tanggal mulai sewa (bukan kalender). Periode [period_start, period_end).
            $table->date('period_start');
            $table->date('period_end');
            $table->date('issue_date');
            // Jatuh tempo = period_start + 5 hari (keputusan A.2, H+5).
            $table->date('due_date');
            // Komponen biaya HANYA sewa kamar; tidak ada iuran air. Token listrik self-paid.
            $table->decimal('rent_amount', 12, 2);
            $table->decimal('total_amount', 12, 2);
            // unpaid | paid. "Menunggu verifikasi"/"terlambat"/"ditolak" diturunkan dari payments & due_date.
            $table->string('status')->default('unpaid')->index();
            $table->timestamps();

            $table->unique(['resident_id', 'period_start']);
            $table->index(['status', 'due_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};
