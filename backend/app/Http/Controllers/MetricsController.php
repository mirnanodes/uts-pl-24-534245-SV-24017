<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;
use Prometheus\CollectorRegistry;
use Prometheus\RenderTextFormat;

class MetricsController extends Controller
{
    /**
     * GET /metrics: read by Prometheus through the internal port 9000 only.
     */
    public function __invoke(CollectorRegistry $registry): Response
    {
        $body = (new RenderTextFormat)->render($registry->getMetricFamilySamples());

        return response($body, 200, ['Content-Type' => RenderTextFormat::MIME_TYPE]);
    }
}
