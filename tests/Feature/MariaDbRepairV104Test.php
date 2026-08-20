<?php

namespace Tests\Feature;

use Tests\TestCase;

class MariaDbRepairV104Test extends TestCase
{
    public function test_windows_mariadb_repair_tolerates_empty_process_output(): void
    {
        $repair = file_get_contents(base_path('scripts/repair_local_mariadb_auth.ps1'));

        $this->assertStringContainsString('function Read-ProcessTextFile', $repair);
        $this->assertStringContainsString('$null -eq $content', $repair);
        $this->assertStringContainsString('([string]$content).Trim()', $repair);
        $this->assertStringContainsString('ExitCode = 999', $repair);
        $this->assertStringNotContainsString('(Get-Content -LiteralPath $ErrFile -Raw -ErrorAction SilentlyContinue).Trim()', $repair);
    }
}
