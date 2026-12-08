<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rooms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('building_id')->constrained('buildings')->cascadeOnUpdate()->restrictOnDelete();
            $table->string('number');
            $table->unsignedTinyInteger('floor')->default(1);
            $table->string('size', 50);
            // Komponen biaya HANYA sewa kamar (keputusan A.2); tidak ada iuran air. Token listrik self-paid.
            $table->decimal('monthly_rent', 12, 2);
            // available | booked | occupied | maintenance
            $table->string('status')->default('available')->index();
            $table->date('available_at')->nullable();
            $table->text('description')->nullable();
            $table->string('photo')->nullable();
            $table->text('terms')->nullable();
            $table->timestamps();

            $table->unique(['building_id', 'number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rooms');
    }
};
