<?php

namespace Tests\Feature;

use Tests\TestCase;

class MetricsTest extends TestCase
{
    public function test_metrics_endpoint_counts_requests_by_route_pattern_and_status(): void
    {
        $this->getJson('/api/health')->assertOk();
        $this->getJson('/api/gears')->assertUnauthorized();

        $response = $this->get('/metrics')->assertOk();

        $this->assertStringContainsString('text/plain', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('app_http_requests_total{method="GET",route="/api/health",status="200"} 1', $response->getContent());
        $this->assertStringContainsString('app_http_requests_total{method="GET",route="/api/gears",status="401"} 1', $response->getContent());
        $this->assertStringContainsString('app_http_request_duration_seconds_bucket', $response->getContent());
    }

    public function test_metrics_requests_are_not_counted_themselves(): void
    {
        $this->get('/metrics');

        $this->assertStringNotContainsString('route="/metrics"', $this->get('/metrics')->getContent());
    }
}
