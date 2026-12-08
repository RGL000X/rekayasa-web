<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Role eM-Kost: prospective (calon penghuni) | tenant (penghuni) | admin (admin/pemilik).
            $table->string('role')->default('prospective')->index()->after('password');
            $table->string('whatsapp', 20)->nullable()->after('role');
            $table->text('origin_address')->nullable()->after('whatsapp');
            // Path KTP di storage PRIVAT (bukan direktori publik); akses berotorisasi.
            $table->string('id_card_path')->nullable()->after('origin_address');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['role']);
            $table->dropColumn(['role', 'whatsapp', 'origin_address', 'id_card_path']);
        });
    }
};
