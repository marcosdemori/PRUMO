<?php

namespace Tests\Feature;

use Tests\TestCase;

class AutomationMigrationRecoveryTest extends TestCase
{
    public function test_automation_migration_uses_short_index_and_can_resume_after_partial_failure(): void
    {
        $migration = file_get_contents(base_path('database/migrations/2026_08_19_000008_create_automation_tables.php'));

        $this->assertStringContainsString("WAITLIST_STATUS_DATES_INDEX = 'waitlist_company_status_dates_idx'", $migration);
        $this->assertStringContainsString("Schema::hasTable('automation_settings')", $migration);
        $this->assertStringContainsString("Schema::hasTable('waitlist_entries')", $migration);
        $this->assertStringContainsString("Schema::hasTable('message_outbox')", $migration);
        $this->assertStringContainsString("Schema::hasColumn('clients', 'marketing_opt_in')", $migration);
        $this->assertStringContainsString('information_schema.statistics', $migration);
        $this->assertStringNotContainsString('$table->index([\'company_id\', \'status\', \'desired_from\', \'desired_until\']);', $migration);
    }
}
