<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained('invoices')->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->decimal('amount', 12, 2);
            // transfer | cash (tunai kepada pemilik). Tidak ada payment gateway/VA/e-wallet.
            $table->string('method');
            // Tanggal pembayaran.
            $table->timestamp('paid_at')->nullable();
            // Nama pengirim (untuk transfer).
            $table->string('sender_name')->nullable();
            // Bukti transfer di storage PRIVAT; wajib untuk method=transfer; akses berotorisasi.
            $table->string('proof_path')->nullable();
            // pending | accepted | rejected. Riwayat tidak dihapus destruktif.
            $table->string('status')->default('pending')->index();
            $table->text('rejection_reason')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();

            $table->index(['invoice_id', 'status']);
            $table->index(['status', 'paid_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
