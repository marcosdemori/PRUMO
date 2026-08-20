<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class WindowsCentralV112Test extends TestCase
{
    #[Test]
    public function central_windows_has_safe_entrypoint_and_valid_labels(): void
    {
        $bat = file_get_contents(base_path('PRUMO.bat'));

        $this->assertIsString($bat);
        $this->assertStringContainsString('goto :BOOTSTRAP', $bat);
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
