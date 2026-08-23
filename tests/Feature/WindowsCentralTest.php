<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class WindowsCentralTest extends TestCase
{
    #[Test]
    public function central_windows_has_safe_entrypoint_and_valid_labels(): void
    {
        $bat = file_get_contents(base_path('PRUMO.bat'));

        $this->assertIsString($bat);
        $this->assertStringContainsString('goto :BOOTSTRAP', $bat);
        $this->assertStringContainsString(':PUBLISH_HOSTINGER_CORE', $bat);
        $this->assertStringContainsString('mobile\\scripts\\Gerar-Apk.ps1', $bat);
        $this->assertStringContainsString('scripts\\publish-mobile-hostinger.ps1', $bat);
        $this->assertStringNotContainsString('publish_mobile_hostinger.mjs', $bat);
        $this->assertStringContainsString('Configurar canal Hostinger - FTP/FTPS/SFTP', $bat);
        $this->assertStringContainsString('Testar conexao Hostinger', $bat);
        $this->assertStringContainsString('Publicar pacote pronto na Hostinger', $bat);
        $this->assertStringContainsString('Listar arquivos publicados na Hostinger', $bat);
        $this->assertStringContainsString('Diagnosticar API Mobile em producao', $bat);
        $this->assertStringContainsString('check_production_mobile.ps1', $bat);
        $this->assertStringContainsString(':MENU_MOBILE_ADVANCED', $bat);
        $this->assertStringContainsString('ROTINA PRINCIPAL', $bat);
        $this->assertStringContainsString('Validar assinatura Android ^(abre assistente se ainda nao existir^)', $bat);

        $mobileGenerator = file_get_contents(base_path('mobile/scripts/Gerar-Apk.ps1'));
        $this->assertIsString($mobileGenerator);
        $this->assertStringContainsString('Find-PSObjectProperty', $mobileGenerator);
        $this->assertStringContainsString('package-lock-v3-normalized', $mobileGenerator);
        $this->assertStringNotContainsString('$package.PSObject.Properties[$sectionName]', $mobileGenerator);
        $this->assertStringNotContainsString("$entry.PSObject.Properties['version']", $mobileGenerator);
        $this->assertStringContainsString('Initialize-ShortAndroidBuildPath', $mobileGenerator);
        $this->assertStringContainsString("Require-Command 'subst.exe'", $mobileGenerator);
        $this->assertStringContainsString('Reset-NativeCxxCachesForShortPath', $mobileGenerator);
        $this->assertStringContainsString('short-build-path=subst-v1', $mobileGenerator);

        $signing = file_get_contents(base_path('scripts/configure-android-signing.ps1'));
        $this->assertIsString($signing);
        $this->assertStringContainsString('Abrindo o assistente de primeira configuracao', $signing);
        $this->assertStringContainsString("Write-Host ('[ERRO] ' + $_.Exception.Message)", $signing);
        $this->assertSame(1, preg_match_all('/^:LOAD_LOCAL_VERSION\r?$/m', $bat));
        $this->assertDoesNotMatchRegularExpression('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', $bat);

        preg_match_all('/^:([A-Za-z0-9_]+)\r?$/m', $bat, $matches);
        $labels = array_map('strtoupper', $matches[1]);
        $counts = array_count_values($labels);
        $duplicates = array_filter($counts, fn (int $count): bool => $count !== 1);
        $this->assertSame([], $duplicates);

        preg_match_all('/(?:goto|call)\s+:([A-Za-z0-9_]+)/i', $bat, $refs);
        foreach (array_unique($refs[1]) as $label) {
            $this->assertContains(strtoupper($label), $labels, "Label ausente: {$label}");
        }
    }
}
