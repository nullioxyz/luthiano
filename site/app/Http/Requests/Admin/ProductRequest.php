<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        // Lista vazia some do envio multipart; sem isto não daria para limpar a ficha ou os selos.
        $this->merge([
            'specs' => collect((array) $this->input('specs'))
                ->filter(fn ($spec) => filled($spec['label'] ?? null) || filled($spec['value'] ?? null))
                ->values()
                ->all(),
            'badges' => collect((array) $this->input('badges'))->filter()->values()->all(),
        ]);
    }

    public function rules(): array
    {
        return [
            'category_id' => ['required', Rule::exists('category', 'id')->whereNull('deleted_at')],
            'title' => ['required', 'string', 'max:150'],
            'subtitle' => ['nullable', 'string', 'max:150'],
            'brand' => ['nullable', 'string', 'max:100'],
            'type' => ['nullable', 'string', 'max:60'],
            'description' => ['nullable', 'string'],
            'price' => ['nullable', 'numeric', 'between:0,99999999'],
            'specs' => ['array', 'max:40'],
            'specs.*.label' => ['required', 'string', 'max:60'],
            'specs.*.value' => ['required', 'string', 'max:255'],
            'badges' => ['array', 'max:6'],
            'badges.*' => ['string', 'max:40'],
            'max_installments' => ['nullable', 'integer', 'between:1,24'],
            'payment_note' => ['nullable', 'string', 'max:255'],
            'active' => ['required', 'boolean'],
            'featured' => ['required', 'boolean'],
            'sold' => ['required', 'boolean'],
            'position' => ['nullable', 'integer', 'min:1'],
            'files' => ['nullable', 'array', 'max:10'],
            'files.*' => ['image', 'mimes:jpeg,png,jpg', 'max:10240'],
        ];
    }

    public function attributes(): array
    {
        return [
            'category_id' => 'categoria',
            'title' => 'título',
            'subtitle' => 'subtítulo',
            'brand' => 'marca',
            'type' => 'tipo',
            'description' => 'descrição',
            'price' => 'preço',
            'specs.*.label' => 'nome do item da ficha',
            'specs.*.value' => 'valor do item da ficha',
            'specs' => 'ficha técnica',
            'badges' => 'selos',
            'badges.*' => 'selo',
            'max_installments' => 'parcelas',
            'payment_note' => 'observação de pagamento',
            'position' => 'posição na lista',
            'files' => 'fotos',
            'files.*' => 'foto',
        ];
    }

    public function messages(): array
    {
        return ['files.*.max' => 'Cada foto pode ter no máximo 10 MB.'];
    }
}
