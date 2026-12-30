<?php

namespace App\Http\Requests\ClientAreaTiktokVideo;

use App\Models\ClientAreaTiktokVideo;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreClientAreaTiktokVideoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage-user-management') ?? false;
    }

    /**
     * @return array<string, array<int, \Closure|ValidationRule|string>>
     */
    public function rules(): array
    {
        return [
            'platform' => ['required', Rule::in([ClientAreaTiktokVideo::PLATFORM_YOUTUBE])],
            'video_id' => ['required', 'string', 'max:30', 'regex:/^[A-Za-z0-9_-]+$/'],
            'video_url' => [
                'required',
                'string',
                'max:500',
                'url:http,https',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if ($this->input('video_id') === null) {
                        $fail('Link video tidak valid. Tempel URL/embed YouTube (https://www.youtube.com/embed/ID) atau URL video TikTok (https://www.tiktok.com/@username/video/ID).');
                    }
                },
            ],
            'title' => ['required', 'string', 'max:150'],
            // Format yang bisa diputar langsung di browser dan aplikasi mobile. MIME dicek lewat isi file (bukan mimes:),
            // karena penebak ekstensi Laravel memetakan video QuickTime ke "qt", sehingga file .mov yang sah bisa ditolak.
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

    protected function prepareForValidation(): void
    {
        $submitted = $this->input('video_url');
        $detected = is_string($submitted) ? ClientAreaTiktokVideo::detect($submitted) : null;

        $this->merge([
            'platform' => $detected['platform'] ?? null,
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
            'platform.in' => 'Video TikTok dikelola di menu Video Client Area.',
            'video_id.required' => 'Link video tidak valid. Tempel URL/embed YouTube (https://www.youtube.com/embed/ID) atau URL video TikTok (https://www.tiktok.com/@username/video/ID).',
            'platform.required' => 'Link video tidak valid. Tempel URL/embed YouTube (https://www.youtube.com/embed/ID) atau URL video TikTok (https://www.tiktok.com/@username/video/ID).',
            'video_id.regex' => 'Link video tidak valid. Tempel URL/embed YouTube (https://www.youtube.com/embed/ID) atau URL video TikTok (https://www.tiktok.com/@username/video/ID).',
            'video_file.mimetypes' => 'Format video tidak didukung. Gunakan MP4, M4V, MOV, WebM, atau MKV.',
            'video_file.extensions' => 'Format video tidak didukung. Gunakan MP4, M4V, MOV, WebM, atau MKV.',
            'video_file.max' => 'Ukuran video maksimal 100 MB.',
            'video_url.url' => 'Link video tidak valid. Tempel URL/embed YouTube (https://www.youtube.com/embed/ID) atau URL video TikTok (https://www.tiktok.com/@username/video/ID).',
        ];
    }
}
