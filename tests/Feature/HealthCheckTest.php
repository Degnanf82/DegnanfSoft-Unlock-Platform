<?php

namespace Tests\Feature;

use Tests\TestCase;

class HealthCheckTest extends TestCase
{
    public function test_web_health_endpoint_is_available(): void
    {
        $this->get('/up')->assertOk();
    }

    public function test_api_health_endpoint_returns_platform_identity(): void
    {
        $this->getJson('/api/v1/health')
            ->assertOk()
            ->assertJsonPath('status', 'ok')
            ->assertJsonPath('service', 'degnanfsoft-unlock-platform');
    }
}
