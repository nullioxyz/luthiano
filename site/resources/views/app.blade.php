<!DOCTYPE html>
<html lang="pt-BR">

@php
    $isAdmin = request()->is('gestao', 'gestao/*');
    $props = $page['props'];
    $siteName = config('app.name');

    $title = $props['meta_title'] ?? data_get($props, 'site.meta_title') ?? $siteName;
    $title = $title === $siteName ? $siteName : "{$title} | {$siteName}";
    $description = strip_tags($props['meta_description'] ?? data_get($props, 'site.meta_description') ?? $siteName);

    // Item da media-library ou foto fixa, que já traz os endereços prontos.
    $image = $props['meta_image'] ?? null;
    $imageUrl = match (true) {
        ! $image => null,
        isset($image['sources']) => url($image['sources'][800]),
        default => route('file.index', ['uuid' => $image['uuid'], 'size' => 'md', 'format' => 'jpg']),
    };

    $facebook = config('services.facebook');
    $google = config('services.google_analytics');
    $tracking = config('site.tracking') && ! $isAdmin ? [
        'collectUrl' => \Illuminate\Support\Facades\URL::temporarySignedRoute('analytics.collect', now()->addHours(12), absolute: false),
        'gaMeasurementId' => $google['enabled'] ? $google['measurement_id'] : null,
        'metaPixelId' => $facebook['pixel_enabled'] ? $facebook['pixel_id'] : null,
        'metaEventsUrl' => $facebook['capi_enabled'] ? route('meta.events', absolute: false) : null,
    ] : null;
@endphp

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title inertia>{{ $title }}</title>
    <meta name="description" content="{{ $description }}">
    <meta name="robots" content="{{ $isAdmin ? 'noindex,nofollow' : 'index,follow' }}">
    <link rel="icon" href="/favicon.ico" sizes="48x48">
    <link rel="icon" href="/icon-192.png" type="image/png" sizes="192x192">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">
    <link rel="canonical" href="{{ url()->current() }}">

    <meta property="og:site_name" content="{{ $siteName }}">
    <meta property="og:title" content="{{ $title }}">
    <meta property="og:description" content="{{ $description }}">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:type" content="website">
    <meta name="twitter:card" content="summary_large_image">
    @if($imageUrl)
        <meta property="og:image" content="{{ $imageUrl }}">
    @endif

    @routes
    @if($tracking)
        <script>window.trackingConfig = @js($tracking);</script>
    @endif
    @viteReactRefresh
    @vite(array_values(array_filter([
        'resources/css/app.css',
        $isAdmin ? null : 'resources/themes/'.config('site.theme').'/theme.css',
        'resources/js/app.jsx',
    ])))
</head>

<body class="{{ $isAdmin ? 'admin antialiased' : 'site' }}">
    @inertia
</body>

</html>
