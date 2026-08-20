<?php

namespace Tests\Feature;

use Tests\TestCase;

class LocalDatabaseGuardV103Test extends TestCase
{
    public function test_local_database_preflight_and_process_guard_are_packaged(): void
    {
        $preflight = file_get_contents(base_path('scripts/check_database_connection.php'));
        $repair = file_get_contents(base_path('scripts/repair_local_mariadb_auth.ps1'));
        $bat = file_get_contents(base_path('PRUMO.bat'));
        $bootstrap = file_get_contents(base_path('bootstrap/app.php'));

        $this->assertStringContainsString("DB_URL está ativo", $preflight);
        $this->assertStringContainsString("DB_USERNAME=root", $preflight);
        $this->assertStringContainsString("CURRENT_USER()", $preflight);
        $this->assertStringContainsString("DB_URL' -Value ''", $repair);
        $this->assertStringContainsString('check_database_connection.php', $bat);
        $this->assertStringContainsString('stop_local_processes.ps1', $bat);
        $this->assertStringContainsString('auth_gssapi_client', $bootstrap);
        $this->assertFileExists(resource_path('views/errors/database.blade.php'));
    }
}
