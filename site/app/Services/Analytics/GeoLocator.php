<?php

namespace App\Services\Analytics;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

/**
 * País e cidade pelos cabeçalhos do proxy (Cloudflare, Vercel, CloudFront). O serviço externo
 * recebe o IP do visitante e só é consultado com GEOIP_FALLBACK_ENABLED=true.
 */
class GeoLocator
{
    public function locate(Request $request, mixed $timezone): array
    {
        $header = fn (string ...$names) => $this->text(collect($names)->map(fn ($name) => $request->header($name))->first(fn ($value) => filled($value)));
        $code = $this->countryCode($header('CF-IPCountry', 'X-Vercel-IP-Country', 'CloudFront-Viewer-Country'));

        $geo = [
            'country_code' => $code,
            'country_name' => $header('X-Vercel-IP-Country-Name', 'CloudFront-Viewer-Country-Name') ?? $this->countryName($code),
            'city' => $header('X-Vercel-IP-City', 'CF-IPCity', 'CloudFront-Viewer-City'),
            'timezone' => $this->text($timezone),
        ];

        if (in_array(null, $geo, true)) {
            foreach ($this->lookup($request->ip()) as $key => $value) {
                $geo[$key] ??= $value;
            }
        }

        $geo['country_name'] = $geo['country_name'] ? Str::limit($geo['country_name'], 80, '') : null;
        $geo['timezone'] = $geo['timezone'] ? Str::limit($geo['timezone'], 64, '') : null;

        return $geo;
    }

    private function lookup(?string $ip): array
    {
        $config = config('services.geoip');
        $publicIp = filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE);

        if (! $config['enabled'] || ! $config['endpoint'] || ! $publicIp) {
            return [];
        }

        try {
            $request = Http::timeout(max((int) $config['timeout'], 1))->acceptJson();
            $data = ($config['token'] ? $request->withToken($config['token']) : $request)
                ->get(str_replace('{ip}', $publicIp, $config['endpoint']))
                ->throw()
                ->json() ?? [];
        } catch (Throwable) {
            return [];
        }

        return [
            'country_code' => $this->countryCode($this->text($data['country_code'] ?? $data['country'] ?? null)),
            'country_name' => $this->text($data['country_name'] ?? $data['country'] ?? null),
            'city' => $this->text($data['city'] ?? null),
            'timezone' => $this->text($data['timezone'] ?? null),
        ];
    }

    private function countryCode(?string $value): ?string
    {
        return $value && strlen($value) === 2 ? Str::upper($value) : null;
    }

    private function countryName(?string $code): ?string
    {
        return $code && class_exists('Locale') ? (\Locale::getDisplayRegion("-{$code}", 'pt') ?: null) : null;
    }

    private function text(mixed $value): ?string
    {
        return is_string($value) ? (Str::limit(trim($value), 120, '') ?: null) : null;
    }
}
