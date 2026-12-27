<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Analytics\MetricsService;
use Illuminate\Http\JsonResponse;
use Inertia\Inertia;
use Inertia\Response;

class AnalyticsController extends Controller
{
    public function __construct(private readonly MetricsService $metrics) {}

    public function index(): Response
    {
        return Inertia::render('Analytics/Index', [
            'metrics' => $this->metrics->build(),
            'tracking' => $this->metrics->tracking(),
        ]);
    }

    public function metrics(): JsonResponse
    {
        return response()->json($this->metrics->build());
    }
}
