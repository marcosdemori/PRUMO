<?php

namespace Tests\Feature;

use Tests\TestCase;

class EnterpriseHardeningV220Test extends TestCase
{
    public function test_enterprise_services_exist(): void
    {
        $this->assertTrue(class_exists(\App\Services\EnterpriseAuditService::class));
        $this->assertTrue(class_exists(\App\Services\EnterpriseHealthService::class));
    }
}
