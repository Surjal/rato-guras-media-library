<?php

namespace RatoGuras\MediaLibrary\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class MediaUploadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $allowed = (array) config('media-library.allowed_mime_types', []);
        $mimesRule = !empty($allowed) ? 'mimetypes:' . implode(',', $allowed) : 'file';

        return [
            'file' => [
                'required',
                'file',
                $mimesRule,
                'max:' . (int) config('media-library.max_file_size', 20480),
            ],
            'directory' => ['nullable', 'string', 'max:255'],
            'folder' => ['nullable', 'string', 'max:255'],
            'subfolder' => ['nullable', 'string', 'max:255'],
            'collection' => ['nullable', 'string', 'max:100'],
            'title' => ['nullable', 'string', 'max:255'],
            'alt_text' => ['nullable', 'string', 'max:255'],
            'metadata' => ['nullable', 'array'],
        ];
    }
}
