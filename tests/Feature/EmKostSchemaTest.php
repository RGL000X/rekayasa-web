<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class EmKostSchemaTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function em_kost_tables_are_created(): void
    {
        $tables = [
            'users', 'buildings', 'facilities', 'rooms', 'facility_room',
            'bookings', 'residents', 'invoices', 'payments', 'complaints',
            'complaint_events', 'notifications',
        ];

        foreach ($tables as $table) {
            $this->assertTrue(Schema::hasTable($table), "Table {$table} should exist.");
        }
    }

    /** @test */
    public function users_table_has_em_kost_profile_columns(): void
    {
        foreach (['role', 'whatsapp', 'origin_address', 'id_card_path'] as $column) {
            $this->assertTrue(Schema::hasColumn('users', $column), "users.{$column} should exist.");
        }
    }

    /** @test */
    public function inventory_tables_are_not_recreated(): void
    {
        foreach (['products', 'stocks'] as $table) {
            $this->assertFalse(Schema::hasTable($table), "Legacy inventory table {$table} should not exist.");
        }
    }
}
