<?php

namespace App\Http\Requests\Admin;

use App\Rules\PlayableVideo;
use Illuminate\Foundation\Http\FormRequest;

class VideoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'active' => ['required', 'boolean'],
            'file' => [
                $this->route('video') ? 'nullable' : 'required',
                'bail', 'file', 'mimetypes:video/mp4,video/quicktime,video/x-m4v', 'max:'.config('site.video_max_mb') * 1024, new PlayableVideo,
            ],
            'cover' => ['nullable', 'image', 'mimes:jpeg,png,jpg', 'max:10240'],
        ];
    }

    public function attributes(): array
    {
        return ['title' => 'título', 'description' => 'texto', 'file' => 'vídeo', 'cover' => 'capa'];
    }

    public function messages(): array
    {
        return [
            'file.required' => 'Escolha o vídeo.',
            'file.uploaded' => 'O vídeo não chegou inteiro. Tente de novo.',
            'file.mimetypes' => 'Envie o vídeo em MP4 ou MOV.',
            'file.max' => 'O vídeo pode ter no máximo '.config('site.video_max_mb').' MB.',
            'cover.max' => 'A capa pode ter no máximo 10 MB.',
        ];
    }
}
