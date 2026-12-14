<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Cache;
use RuntimeException;
use Tests\TestCase;

class HealthTest extends TestCase
{
    public function test_health_endpoint_reports_every_dependency_as_up(): void
    {
        $this->getJson('/api/health')
            ->assertOk()
            ->assertJsonPath('status', 'ok')
            ->assertJsonPath('failing', [])
            ->assertJsonPath('checks.database.status', 'up')
            ->assertJsonPath('checks.cache.status', 'up')
            ->assertJsonStructure(['status', 'failing', 'checks', 'app', 'server', 'php_version', 'time']);
    }

    public function test_health_is_also_available_at_the_root_path(): void
    {
        $this->getJson('/health')
            ->assertOk()
            ->assertJsonPath('status', 'ok');
    }

    public function test_health_returns_503_and_names_the_database_when_it_is_down(): void
    {
        config([
            'database.default' => 'mysql',
            'database.connections.mysql.host' => '127.0.0.1',
            'database.connections.mysql.port' => 1,
        ]);

        $this->getJson('/api/health')
            ->assertStatus(503)
            ->assertJsonPath('status', 'down')
            ->assertJsonPath('failing', ['database'])
            ->assertJsonPath('checks.database.status', 'down')
            ->assertJsonPath('checks.cache.status', 'up');
    }

    public function test_health_returns_503_and_names_the_cache_when_it_is_down(): void
    {
        Cache::shouldReceive('put')->andThrow(new RuntimeException('cache mati'));

        $this->getJson('/api/health')
            ->assertStatus(503)
            ->assertJsonPath('failing', ['cache'])
            ->assertJsonPath('checks.database.status', 'up');
    }
}
