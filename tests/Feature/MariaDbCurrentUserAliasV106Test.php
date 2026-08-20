<?php

namespace Tests\Feature;

use Tests\TestCase;

class MariaDbCurrentUserAliasV106Test extends TestCase
{
    public function test_database_preflight_uses_neutral_aliases_for_mariadb_current_user(): void
    {
        $preflight = file_get_contents(base_path('scripts/check_database_connection.php'));

        $this->assertStringContainsString('CURRENT_USER() AS authenticated_account', $preflight);
        $this->assertStringContainsString('DATABASE() AS selected_database', $preflight);
        $this->assertStringContainsString('$row->authenticated_account', $preflight);
        $this->assertStringContainsString('$row->selected_database', $preflight);
        $this->assertStringNotContainsString('AS current_user', $preflight);
        $this->assertStringNotContainsString('AS current_database', $preflight);
    }
}
