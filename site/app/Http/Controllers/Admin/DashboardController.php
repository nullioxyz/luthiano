<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Analytics\MetricsService;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __construct(private readonly MetricsService $metrics) {}

    public function index(): Response
    {
        return Inertia::render('Dashboard', [
            'metrics' => $this->metrics->build(),
            'tracking' => $this->metrics->tracking(),
        ]);
    }
}
