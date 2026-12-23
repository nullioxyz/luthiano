<?php

namespace App\Http\Requests\Admin;

use App\Models\Institucional;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class InstitucionalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'section' => ['required', Rule::in(array_keys(Institucional::SECTIONS))],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'description_secondary' => ['nullable', 'string'],
            'active' => ['required', 'boolean'],
            'order' => ['required', 'integer', 'min:0'],
            'files' => ['nullable', 'array', 'max:10'],
            'files.*' => ['image', 'mimes:jpeg,png,jpg', 'max:10240'],
        ];
    }

    public function attributes(): array
    {
        return [
            'section' => 'seção',
            'title' => 'título',
            'description' => 'texto',
            'description_secondary' => 'segundo texto',
            'order' => 'ordem',
            'files' => 'fotos',
            'files.*' => 'foto',
        ];
    }

    public function messages(): array
    {
        return ['files.*.max' => 'Cada foto pode ter no máximo 10 MB.'];
    }
}
