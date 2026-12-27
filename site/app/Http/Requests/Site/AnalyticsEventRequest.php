<?php

namespace App\Http\Requests\Site;

use Illuminate\Foundation\Http\FormRequest;

class AnalyticsEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'event_name' => ['required', 'string', 'max:80', 'regex:/^[a-z0-9_]+$/'],
            'page_key' => ['nullable', 'string', 'max:80'],
            'page_path' => ['nullable', 'string', 'max:255'],
            'page_location' => ['nullable', 'string', 'max:500'],
            'page_title' => ['nullable', 'string', 'max:255'],
            'locale' => ['nullable', 'string', 'max:10'],
            'session_key' => ['nullable', 'string', 'max:128'],
            'visitor_id' => ['nullable', 'string', 'max:128'],
            'source' => ['nullable', 'string', 'max:50'],
            'referrer' => ['nullable', 'string', 'max:500'],
            'payload' => ['nullable', 'array'],
            'consent_preferences' => ['nullable', 'array'],
            'consent_preferences.analytics' => ['nullable', 'boolean'],
            'consent_preferences.marketing' => ['nullable', 'boolean'],
            'occurred_at' => ['nullable', 'date'],
        ];
    }

    public function consent(): array
    {
        return [
            'necessary' => true,
            'analytics' => $this->boolean('consent_preferences.analytics'),
            'marketing' => $this->boolean('consent_preferences.marketing'),
        ];
    }
}
