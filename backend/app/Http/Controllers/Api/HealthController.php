<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class HealthController extends Controller
{
    /**
     * GET /health and /api/health: used by the Docker healthcheck and the CI smoke test.
     *
     * Replies 200 when every dependency answers, 503 when at least one does not,
     * and names the failing part in "failing". Error details go to the log, not to the response.
     */
    public function __invoke(Request $request): JsonResponse
    {
        $checks = [
            'database' => $this->check('database', fn () => DB::connection()->getPdo()),
            'cache' => $this->check('cache', function () {
                $key = 'health-check:'.uniqid('', true);
                Cache::put($key, 'ok', 10);
                $ok = Cache::get($key) === 'ok';
                Cache::forget($key);

                if (! $ok) {
                    throw new RuntimeException('Nilai yang ditulis ke cache tidak bisa dibaca kembali.');
                }
            }),
        ];

        $failing = array_keys(array_filter($checks, fn (array $check) => $check['status'] !== 'up'));
        $healthy = $failing === [];

        return response()->json([
            'status' => $healthy ? 'ok' : 'down',
            'failing' => $failing,
            'checks' => $checks,
            'app' => config('app.name'),
            'server' => PHP_SAPI,
            'php_version' => PHP_VERSION,
            'time' => now()->toIso8601String(),
        ], $healthy ? Response::HTTP_OK : Response::HTTP_SERVICE_UNAVAILABLE);
    }

    /**
     * @param  callable(): mixed  $probe
     * @return array{status: string, message?: string}
     */
    private function check(string $component, callable $probe): array
    {
        try {
            $probe();

            return ['status' => 'up'];
        } catch (Throwable $e) {
            Log::error("Health check gagal: {$component} tidak bisa dihubungi", [
                'event' => 'health.check_failed',
                'component' => $component,
                'reason' => $e->getMessage(),
                'exception' => $e::class,
            ]);

            return ['status' => 'down', 'message' => ucfirst($component).' tidak bisa dihubungi.'];
        }
    }
}
