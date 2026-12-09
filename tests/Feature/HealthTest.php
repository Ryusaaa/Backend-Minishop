<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;

final class HealthTest extends TestCase
{
    public function test_health_endpoint_returns_ok(): void
    {
        $this->getJson('/up')->assertOk();
    }

    public function test_root_endpoint_returns_json_status(): void
    {
        $this->getJson('/')
            ->assertOk()
            ->assertJson([
                'data' => [
                    'name' => 'MiniShop API',
                    'status' => 'ok',
                ],
            ]);
    }
}
