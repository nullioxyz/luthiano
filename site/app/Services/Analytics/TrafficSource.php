<?php

namespace App\Services\Analytics;

use Illuminate\Support\Str;

/** De onde a visita veio: campanha (utm), busca, rede social, outro site ou acesso direto. */
class TrafficSource
{
    private const SEARCH = ['google.', 'bing.', 'yahoo.', 'duckduckgo.', 'baidu.', 'yandex.'];

    private const SOCIAL = [
        'facebook.com', 'instagram.com', 'tiktok.com', 'linkedin.com', 'twitter.com',
        'x.com', 't.co', 'pinterest.', 'youtube.', 'whatsapp.',
    ];

    public function resolve(?string $pageLocation, ?string $referrer): array
    {
        parse_str((string) parse_url((string) $pageLocation, PHP_URL_QUERY), $query);
        $host = $this->host($referrer);
        $utm = [];

        foreach (['source', 'medium', 'campaign', 'content', 'term'] as $name) {
            $value = $query["utm_{$name}"] ?? null;
            $utm["utm_{$name}"] = is_string($value) ? (Str::limit(trim($value), 120, '') ?: null) : null;
        }

        return [
            ...$utm,
            'referrer_host' => $host,
            'traffic_source' => $utm['utm_source'] ? Str::limit("utm:{$utm['utm_source']}", 80, '') : $this->fromHost($host),
        ];
    }

    private function fromHost(?string $host): string
    {
        $ownHost = $this->host(config('app.url'));

        return match (true) {
            ! $host => 'direct',
            $ownHost && Str::contains($host, $ownHost) => 'internal',
            Str::contains($host, self::SEARCH) => 'organic_search',
            Str::contains($host, self::SOCIAL) => 'social',
            default => 'referral',
        };
    }

    private function host(?string $url): ?string
    {
        return Str::lower((string) parse_url((string) $url, PHP_URL_HOST)) ?: null;
    }
}
