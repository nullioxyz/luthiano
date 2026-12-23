<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class SiteSettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    // Aceita o número com máscara e o Instagram com @ ou como link.
    protected function prepareForValidation(): void
    {
        $this->merge([
            'whatsapp' => preg_replace('/\D+/', '', (string) $this->input('whatsapp')) ?: null,
            'instagram' => preg_replace('~^(https?://)?(www\.)?instagram\.com/|^@|[/?].*$~', '', trim((string) $this->input('instagram'))) ?: null,
        ]);
    }

    public function rules(): array
    {
        return [
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:500'],
            'hero_title' => ['nullable', 'string', 'max:150'],
            'hero_description' => ['nullable', 'string', 'max:1000'],
            'whatsapp' => ['nullable', 'digits_between:10,15'],
            'instagram' => ['nullable', 'string', 'max:100', 'regex:/^[A-Za-z0-9._]+$/'],
            'address' => ['nullable', 'string', 'max:500'],
            'business_hours' => ['nullable', 'string', 'max:500'],
            'max_installments' => ['required', 'integer', 'between:1,24'],
            'interest_free' => ['required', 'boolean'],
            'payment_note' => ['nullable', 'string', 'max:255'],
            'warranty_months' => ['nullable', 'integer', 'between:0,120'],
        ];
    }

    public function attributes(): array
    {
        return [
            'meta_title' => 'título para buscadores',
            'meta_description' => 'descrição para buscadores',
            'hero_title' => 'título da abertura',
            'hero_description' => 'texto da abertura',
            'address' => 'endereço',
            'business_hours' => 'horário',
            'max_installments' => 'parcelas',
            'payment_note' => 'observação de pagamento',
            'warranty_months' => 'garantia',
        ];
    }
}
