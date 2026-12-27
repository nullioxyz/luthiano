<?php

namespace App\Services\Analytics;

use Illuminate\Support\Str;

/** Navegador, sistema e tipo de aparelho a partir do user agent. A ordem das listas importa. */
class DeviceDetector
{
    private const BROWSERS = [
        'Edge' => ['edg/'],
        'Opera' => ['opr/', 'opera'],
        'Chrome' => ['chrome/'],
        'Safari' => ['safari/'],
        'Firefox' => ['firefox/'],
        'Internet Explorer' => ['msie', 'trident/'],
    ];

    private const SYSTEMS = [
        'Windows' => ['windows nt'],
        'iOS' => ['iphone', 'ipad', 'ipod'],
        'Android' => ['android'],
        'macOS' => ['mac os x', 'macintosh'],
        'Linux' => ['linux'],
    ];

    public function detect(?string $userAgent): array
    {
        $agent = Str::lower((string) $userAgent);
        $androidTablet = Str::contains($agent, 'android') && ! Str::contains($agent, 'mobile');

        return [
            'browser' => $this->match($agent, self::BROWSERS),
            'os' => $this->match($agent, self::SYSTEMS),
            'device_type' => match (true) {
                Str::contains($agent, 'ipad') || $androidTablet => 'tablet',
                Str::contains($agent, ['mobile', 'iphone', 'ipod']) => 'mobile',
                default => 'desktop',
            },
        ];
    }

    private function match(string $agent, array $options): string
    {
        foreach ($options as $name => $signs) {
            if (Str::contains($agent, $signs)) {
                return $name;
            }
        }

        return 'Unknown';
    }
}
