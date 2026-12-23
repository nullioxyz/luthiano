<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Http\Requests\Site\AnalyticsEventRequest;
use App\Services\Analytics\EventRecorder;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;

class AnalyticsController extends Controller
{
    public function collect(AnalyticsEventRequest $request, EventRecorder $recorder): JsonResponse
    {
        if (! config('site.tracking') || $this->fromAnotherSite($request->validated('page_location'))) {
            return response()->json(['status' => 'ignored'], 202);
        }

        $recorder->record($request);

        return response()->json(['status' => 'ok']);
    }

    private function fromAnotherSite(?string $pageLocation): bool
    {
        $host = parse_url((string) $pageLocation, PHP_URL_HOST);

        return app()->environment('production')
            && $host
            && Str::lower($host) !== Str::lower((string) parse_url(config('app.url'), PHP_URL_HOST));
    }
}
