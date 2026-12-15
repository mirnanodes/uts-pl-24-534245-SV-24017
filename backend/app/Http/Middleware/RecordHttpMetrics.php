<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Prometheus\CollectorRegistry;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Counts every request and how long it took, for Prometheus.
 *
 * Labels use the route pattern (/api/gears/{gear}), never the real URL,
 * so the number of time series stays small no matter how much data there is.
 */
class RecordHttpMetrics
{
    private const DURATION_BUCKETS = [0.05, 0.1, 0.25, 0.5, 1, 2.5, 5];

    public function __construct(private CollectorRegistry $registry) {}

    public function handle(Request $request, Closure $next): Response
    {
        $startedAt = hrtime(true);

        $response = $next($request);

        if (! $request->is('metrics')) {
            $this->record($request, $response, (hrtime(true) - $startedAt) / 1e9);
        }

        return $response;
    }

    private function record(Request $request, Response $response, float $seconds): void
    {
        try {
            $route = '/'.ltrim($request->route()?->uri() ?? 'unmatched', '/');

            $this->registry
                ->getOrRegisterCounter('app', 'http_requests_total', 'Jumlah request HTTP yang dilayani Laravel', ['method', 'route', 'status'])
                ->inc([$request->method(), $route, (string) $response->getStatusCode()]);

            $this->registry
                ->getOrRegisterHistogram('app', 'http_request_duration_seconds', 'Lama Laravel menjawab request', ['method', 'route'], self::DURATION_BUCKETS)
                ->observe($seconds, [$request->method(), $route]);
        } catch (Throwable $e) {
            // Metrics must never break a real request.
            Log::warning('Metrik request gagal dicatat', [
                'event' => 'metrics.record_failed',
                'reason' => $e->getMessage(),
            ]);
        }
    }
}
