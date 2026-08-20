<?php

namespace Tests\Feature;

use Tests\TestCase;

class MariaDbNativeArgsV105Test extends TestCase
{
    public function test_windows_mariadb_repair_quotes_native_arguments_with_spaces(): void
    {
        $repair = file_get_contents(base_path('scripts/repair_local_mariadb_auth.ps1'));

        $this->assertStringContainsString('function ConvertTo-NativeArgument', $repair);
        $this->assertStringContainsString('System.Diagnostics.ProcessStartInfo', $repair);
        $this->assertStringContainsString('RedirectStandardInput = $true', $repair);
        $this->assertStringContainsString('ReadToEndAsync', $repair);
        $this->assertStringContainsString("'--no-defaults'", $repair);
        $this->assertStringContainsString('Test-MariaDbUsageOutput', $repair);
        $this->assertStringContainsString('--plugin-dir=$pluginDir', $repair);
        $this->assertStringNotContainsString('Start-Process -FilePath $Client -ArgumentList', $repair);
    }
}
