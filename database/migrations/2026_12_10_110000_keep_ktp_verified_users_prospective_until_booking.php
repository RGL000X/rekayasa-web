<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('users')
            ->where('role', 'tenant')
            ->whereNotNull('id_card_verified_at')
            ->whereNotExists(fn ($query) => $query
                ->selectRaw('1')
                ->from('residents')
                ->whereColumn('residents.user_id', 'users.id'))
            ->update(['role' => 'prospective']);
    }

    public function down(): void
    {
        // The original role cannot be inferred without promoting new verified applicants incorrectly.
    }
};
