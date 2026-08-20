<?php

namespace Tests\Feature;

use Tests\TestCase;

class MobileNavigationV110Test extends TestCase
{
    public function test_closed_mobile_backdrop_cannot_capture_clicks(): void
    {
        $css = file_get_contents(public_path('css/prumo.css'));
        $js = file_get_contents(public_path('js/prumo.js'));

        $this->assertStringContainsString('.mobile-drawer-backdrop[hidden]{display:none!important}', $css);
        $this->assertStringContainsString('.mobile-drawer-backdrop{pointer-events:none;visibility:hidden}', $css);
        $this->assertStringContainsString('.mobile-drawer-backdrop.open{pointer-events:auto;visibility:visible}', $css);
        $this->assertStringContainsString('backdrop.hidden=true', $js);
        $this->assertStringContainsString("drawer.setAttribute('inert','')", $js);
    }

    public function test_local_environment_unregisters_service_worker_to_avoid_stale_ui_assets(): void
    {
        $partial = file_get_contents(resource_path('views/partials/service-worker.blade.php'));
        $this->assertStringContainsString("app()->environment('local')", $partial);
        $this->assertStringContainsString('registration.unregister()', $partial);
        $this->assertStringContainsString("key.startsWith('prumo-shell-')", $partial);
    }
}
