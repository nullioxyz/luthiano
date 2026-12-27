<?php

namespace App\Services\Meta;

use Illuminate\Http\Request;
use Illuminate\Support\Str;

class MetaEventPayloadBuilder
{
    private const HASHED_USER_FIELDS = [
        'em', 'ph', 'fn', 'ln', 'ct', 'st', 'zp', 'country', 'external_id',
    ];

    /**
     * Meta rejects the whole request with HTTP 400 when custom_data carries a key
     * that is not part of this list. Anything else must travel in custom_properties.
     *
     * @see https://developers.facebook.com/docs/marketing-api/conversions-api/parameters/custom-data
     */
    private const STANDARD_CUSTOM_DATA_FIELDS = [
        'value', 'currency', 'content_name', 'content_category', 'content_ids',
        'content_type', 'contents', 'order_id', 'predicted_ltv', 'num_items',
        'search_string', 'status', 'delivery_category',
    ];

    private const CLICK_ID_PATTERN = '/^fb\.[0-2]\.\d{1,19}\.[A-Za-z0-9_.-]{1,500}$/';

    public function build(
        string $eventName,
        string $eventId,
        string $eventSourceUrl,
        Request $request,
        array $userData = [],
        array $customData = [],
        ?int $eventTime = null,
    ): array {
        $normalizedUserData = [
            'client_ip_address' => $request->ip(),
            'client_user_agent' => $request->userAgent(),
        ];

        foreach ($userData as $key => $value) {
            if ($value === null || $value === '') {
                continue;
            }

            if (in_array($key, self::HASHED_USER_FIELDS, true)) {
                $normalized = $this->normalizeForHash($key, (string) $value);
                if ($normalized !== '') {
                    $normalizedUserData[$key] = hash('sha256', $normalized);
                }

                continue;
            }

            if (in_array($key, ['fbp', 'fbc'], true)) {
                $clickId = trim((string) $value);

                // A malformed fb.<subdomain>.<timestamp>.<id> value makes Meta reject
                // the entire event, so drop it instead of losing the conversion.
                if (preg_match(self::CLICK_ID_PATTERN, $clickId) === 1) {
                    $normalizedUserData[$key] = $clickId;
                }
            }
        }

        return array_filter([
            'event_name' => $eventName,
            'event_time' => $eventTime ?? now()->timestamp,
            'event_id' => $eventId,
            'action_source' => 'website',
            'event_source_url' => $eventSourceUrl,
            'user_data' => array_filter($normalizedUserData, fn ($value) => $value !== null && $value !== ''),
            'custom_data' => $this->normalizeCustomData($customData),
        ], fn ($value) => $value !== [] && $value !== null && $value !== '');
    }

    private function normalizeCustomData(array $customData): array
    {
        $filtered = array_filter($customData, fn ($value) => $value !== null && $value !== '' && $value !== []);

        $standard = array_intersect_key($filtered, array_flip(self::STANDARD_CUSTOM_DATA_FIELDS));
        $properties = array_diff_key($filtered, $standard);

        if ($properties !== []) {
            $standard['custom_properties'] = array_map(
                fn ($value) => is_scalar($value) ? $value : json_encode($value),
                $properties,
            );
        }

        return $standard;
    }

    private function normalizeForHash(string $field, string $value): string
    {
        $value = Str::lower(trim($value));

        if ($field === 'ph') {
            return preg_replace('/\D+/', '', $value) ?? '';
        }

        if ($field === 'em') {
            return $value;
        }

        $value = Str::ascii($value);

        return preg_replace('/[^a-z0-9]/', '', $value) ?? '';
    }
}
