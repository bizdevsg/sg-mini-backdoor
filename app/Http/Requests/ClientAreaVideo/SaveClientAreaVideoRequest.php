<?php

namespace App\Http\Requests\ClientAreaVideo;

use App\Models\ClientAreaTiktokVideo;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class SaveClientAreaVideoRequest extends FormRequest
{
    private const INVALID_LINK = 'Link video tidak valid. Tempel URL video TikTok (https://www.tiktok.com/@username/video/ID).';

    public function authorize(): bool
    {
        return $this->user()?->can('manage-user-management') ?? false;
    }

    /**
     * @return array<string, array<int, ValidationRule|string>>
     */
    public function rules(): array
    {
        return [
            'video_id' => ['nullable', 'string'],
            'video_url' => ['bail', 'required', 'string', 'max:500', 'url:http,https'],
            'title' => ['required', 'string', 'max:150'],
            'video_file' => [
                'nullable',
                'file',
                'mimetypes:video/mp4,video/x-m4v,video/quicktime,video/webm,video/x-matroska',
                'extensions:mp4,m4v,mov,webm,mkv',
                'max:102400',
            ],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<int, \Closure>
     */
    public function after(): array
    {
        return [
            function ($validator): void {
                if ($this->input('video_id') === null && ! $validator->errors()->has('video_url')) {
                    $validator->errors()->add('video_url', self::INVALID_LINK);
                }
            },
        ];
    }

    protected function prepareForValidation(): void
    {
        $submitted = $this->input('video_url');
        $detected = is_string($submitted) ? ClientAreaTiktokVideo::detect($submitted) : null;

        if (($detected['platform'] ?? null) !== ClientAreaTiktokVideo::PLATFORM_TIKTOK) {
            $detected = null;
        }

        $this->merge([
            'video_url' => $detected['video_url'] ?? (is_string($submitted) ? trim($submitted) : ''),
            'video_id' => $detected['video_id'] ?? null,
            'is_active' => $this->boolean('is_active'),
        ]);
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'video_url.url' => self::INVALID_LINK,
            'video_file.mimetypes' => 'Format video tidak didukung. Gunakan MP4, M4V, MOV, WebM, atau MKV.',
            'video_file.extensions' => 'Format video tidak didukung. Gunakan MP4, M4V, MOV, WebM, atau MKV.',
            'video_file.max' => 'Ukuran video maksimal 100 MB.',
        ];
    }
}
